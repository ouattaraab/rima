<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Referential\Services\ReferentialResolver;

/**
 * Wrapper typé sur ReferentialResolver pour les 44 paramètres PRM du CDC.
 *
 * Chaque méthode renvoie la valeur active du paramètre à la date courante,
 * avec fallback sur les valeurs par défaut documentées dans HYPOTHESES_TRAVAIL_MVP1.md §H5.
 *
 * Usage :
 *   $prm = app(PrmResolver::class);
 *   $delay = $prm->renewalDelayMonths();
 */
class PrmResolver
{
    /**
     * Resout un parametre PRM avec fallback, caste en int.
     */
    protected function resolveInt(string $code, int $default): int
    {
        $value = ReferentialResolver::raw($code);
        if ($value === null) {
            return $default;
        }
        if (is_array($value) && isset($value['value'])) {
            return (int) $value['value'];
        }
        return (int) $value;
    }

    protected function resolveFloat(string $code, float $default): float
    {
        $value = ReferentialResolver::raw($code);
        if ($value === null) {
            return $default;
        }
        if (is_array($value) && isset($value['value'])) {
            return (float) $value['value'];
        }
        return (float) $value;
    }

    protected function resolveString(string $code, string $default): string
    {
        $value = ReferentialResolver::raw($code);
        if ($value === null) {
            return $default;
        }
        if (is_array($value) && isset($value['value'])) {
            return (string) $value['value'];
        }
        return (string) $value;
    }

    protected function resolveArray(string $code, array $default): array
    {
        $value = ReferentialResolver::raw($code);
        if ($value === null) {
            return $default;
        }
        if (is_array($value) && isset($value['value']) && is_array($value['value'])) {
            return $value['value'];
        }
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            return array_map('trim', explode(',', $value));
        }
        return $default;
    }

    /** Délai minimum entre deux renouvellements programmés (mois). */
    public function renewalDelayMonths(): int
    {
        return $this->resolveInt('PRM-01', 12);
    }

    /**
     * Durée théorique utilisation standard (mois) - valeur DEFAULT.
     * @deprecated Lot 1 F02 : utiliser theoreticalUsageMonthsFor($direction, $contractType)
     *             pour respecter RG-F02-01 (PRM paramétrable par direction ET par type de contrat).
     *             Conservée pour rétro-compatibilité ; renvoie la valeur DEFAULT.
     */
    public function theoreticalUsageMonths(): int
    {
        $v = $this->resolveValueByCode('PRM-02', 'DEFAULT');
        return $v ?? 60;
    }

    /**
     * Lot 1 F02 - RG-F02-01 : durée théorique d'utilisation par direction × type de contrat.
     *
     * Cherche en priorité un ReferentialValue PRM-02 dont le `code` combine la
     * direction et le contract_type (ex : 'DBCG_FLOTTE', 'DLA_CONTRAT').
     * Fallback en cascade : code 'DEFAULT' puis constante 60 mois.
     *
     * Le résolveur est tolérant au casing/espaces : "DBCG", "dbcg" et
     * "Direction Budget et Comptabilité Générale" sont tentés successivement.
     *
     * @param string|null $direction    Direction du véhicule (user_direction ou structure_code)
     * @param string|null $contractType "Flotte" | "Sous contrat" | ...
     */
    public function theoreticalUsageMonthsFor(?string $direction, ?string $contractType): int
    {
        $direction = $direction !== null && trim($direction) !== '' ? trim($direction) : null;
        $contractType = $contractType !== null && trim($contractType) !== '' ? trim($contractType) : null;

        $tried = [];

        // 1. Clé composite direction × contract_type
        if ($direction !== null && $contractType !== null) {
            $key = self::normalizeKeyPart($direction) . '_' . self::normalizeKeyPart($contractType);
            $tried[] = $key;
            $value = $this->resolveValueByCode('PRM-02', $key);
            if ($value !== null) {
                return $value;
            }
        }

        // 2. Clé direction seule (toutes typologies de contrat)
        if ($direction !== null) {
            $key = self::normalizeKeyPart($direction);
            $tried[] = $key;
            $value = $this->resolveValueByCode('PRM-02', $key);
            if ($value !== null) {
                return $value;
            }
        }

        // 3. Clé contract_type seule
        if ($contractType !== null) {
            $key = self::normalizeKeyPart($contractType);
            $tried[] = $key;
            $value = $this->resolveValueByCode('PRM-02', $key);
            if ($value !== null) {
                return $value;
            }
        }

        // 4. DEFAULT (code explicite 'DEFAULT' puis constante 60)
        $default = $this->resolveValueByCode('PRM-02', 'DEFAULT') ?? 60;

        if ($direction !== null || $contractType !== null) {
            \Illuminate\Support\Facades\Log::info(
                '[Lot1 F02] PRM-02 fallback DEFAULT utilise',
                [
                    'direction'     => $direction,
                    'contract_type' => $contractType,
                    'keys_tried'    => $tried,
                    'default_value' => $default,
                ]
            );
        }

        return $default;
    }

    /**
     * Résout une valeur de référentiel par (code_referentiel, code_valeur).
     * Renvoie la valeur numérique (int) ou null si introuvable.
     */
    protected function resolveValueByCode(string $referentialCode, string $valueCode): ?int
    {
        $referential = \App\Domain\Referential\Models\Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            return null;
        }

        $value = \App\Domain\Referential\Models\ReferentialValue::query()
            ->where('referential_id', $referential->id)
            ->where('code', $valueCode)
            ->whereIn('status', ['active', 'scheduled'])
            ->orderByDesc('effective_from')
            ->first();

        if (!$value) {
            return null;
        }

        $raw = $value->value_json;
        if (is_array($raw) && isset($raw['value'])) {
            return (int) $raw['value'];
        }
        if (is_numeric($raw)) {
            return (int) $raw;
        }
        return null;
    }

    /**
     * Normalise une direction ou un type de contrat en clé upper_snake_case ASCII.
     * Ex : "Sous contrat" -> "SOUS_CONTRAT", "Direction Générale" -> "DG" (si alias defini).
     */
    protected static function normalizeKeyPart(string $value): string
    {
        $aliases = [
            'DIRECTION_GENERALE' => 'DG',
            'DIRECTION'          => 'DG', // fallback large
            'SOUS_CONTRAT'       => 'CONTRAT',
            'CONTRATVSC'         => 'CONTRAT',
            'VSC'                => 'CONTRAT',
        ];
        $upper = mb_strtoupper(trim($value));
        // Deaccent via strtr (ne depend pas d'iconv, qui a des artefacts sur Windows).
        $deaccent = [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
            'Æ' => 'AE',
            'Ç' => 'C',
            'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'Ñ' => 'N',
            'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
            'Œ' => 'OE',
            'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'Ý' => 'Y', 'Ÿ' => 'Y',
            'ß' => 'SS',
            "'" => '',
            '`' => '',
        ];
        $ascii = strtr($upper, $deaccent);
        // Tout ce qui n'est pas [A-Z0-9] devient '_'.
        $ascii = preg_replace('/[^A-Z0-9]+/i', '_', $ascii);
        $ascii = trim((string) $ascii, '_');

        if (isset($aliases[$ascii])) {
            return $aliases[$ascii];
        }
        return $ascii;
    }

    /** Horizon alerte renouvellement programme (mois avant échéance théorique). */
    public function renewalAlertMonths(): int
    {
        return $this->resolveInt('PRM-03', 6);
    }

    /** Délai avant alerte mise en service non actée (jours). */
    public function noServiceActedAlertDays(): int
    {
        return $this->resolveInt('PRM-04', 14);
    }

    /** Seuil écart prix sourcing vs budget (%). */
    public function priceVarianceThresholdPercent(): float
    {
        return $this->resolveFloat('PRM-05', 10.0);
    }

    /** Nombre minimum d'offres comparatives exigées en F04. */
    public function minComparativeOffers(): int
    {
        return $this->resolveInt('PRM-06', 3);
    }

    /** Durée standard crédit-bail (mois). */
    public function creditBailStandardMonths(): int
    {
        return $this->resolveInt('PRM-07', 36);
    }

    /** Taille max d'une photo (Mo). */
    public function photoMaxSizeMB(): int
    {
        return $this->resolveInt('PRM-11', 5);
    }

    /** Résolution minimale des photos (largeur px). */
    public function photoMinWidthPx(): int
    {
        return $this->resolveInt('PRM-12', 1280);
    }

    /**
     * Formats de photos acceptés.
     * @return string[]
     */
    public function photoAcceptedFormats(): array
    {
        return $this->resolveArray('PRM-13', ['jpg', 'jpeg', 'png']);
    }

    /** Taux de TVA applicable (%). */
    public function tvaPercent(): float
    {
        return $this->resolveFloat('PRM-14', 18.0);
    }

    /** Nombre maximum de modifications d'une lettre de commande. */
    public function maxOrderModifications(): int
    {
        return $this->resolveInt('PRM-16', 3);
    }

    /** Seuil montant exigeant signature supérieure (millions FCFA). */
    public function signatureThresholdMillion(): int
    {
        return $this->resolveInt('PRM-18', 10);
    }

    /** Délai alerte avant expiration immatriculation provisoire (jours). */
    public function provisionalRegistrationAlertDays(): int
    {
        return $this->resolveInt('PRM-09', 14);
    }

    /** CT-F08-01 : regex PCRE du format immatriculation (CI par défaut).
     *  PRM-26 peut surcharger si le payload JSON contient `pattern`.
     */
    public function registrationNumberRegex(): string
    {
        $raw = ReferentialResolver::raw('PRM-26');
        if (is_array($raw) && !empty($raw['pattern'])) {
            return (string) $raw['pattern'];
        }
        return '/^[0-9]{4}\s?[A-Z]{2}\s?[0-9]{2}$/';
    }

    /** CT-F08-01 : libellé exemple affiché à l'utilisateur. */
    public function registrationNumberExample(): string
    {
        $raw = ReferentialResolver::raw('PRM-26');
        if (is_array($raw) && !empty($raw['example'])) {
            return (string) $raw['example'];
        }
        return '1234 CI 01';
    }

    /** Délai alerte avant échéance théorique du financement (jours). */
    public function financingEndAlertDays(): int
    {
        return $this->resolveInt('PRM-10', 30);
    }

    /**
     * Délai avant la date cible de livraison, au-delà duquel une alerte est émise
     * si la commande (F05) n'a pas été engagée pour une ligne planifiée (RG-F01, p.23).
     * Paramètre PRM-01 "commande_alerte_delai_jours". Défaut : 90 jours (J-90).
     */
    public function commandUnengagedAlertDays(): int
    {
        return $this->resolveInt('PRM-01', 90);
    }

    /**
     * F05 CT-F05-04 : délai en jours avant alerte « Accusé de réception manquant ».
     * Paramètre PRM-19. Défaut : 7 jours ouvrés.
     */
    public function orderAckAlertDays(): int
    {
        return $this->resolveInt('PRM-19', 7);
    }
}
