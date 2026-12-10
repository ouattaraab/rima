<?php

namespace App\Domain\Referential\Services;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use App\Providers\Phase2NotificationServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F42 - Service central qui résout la valeur d'un référentiel à une date donnée.
 */
class ReferentialResolver
{
    public static function value(string $referentialCode, ?string $atDate = null): ?ReferentialValue
    {
        $date = $atDate ? CarbonImmutable::parse($atDate) : CarbonImmutable::now();

        $referential = Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            return null;
        }

        return ReferentialValue::where('referential_id', $referential->id)
            ->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            })
            ->whereIn('status', ['active', 'scheduled'])
            ->orderByDesc('effective_from')
            ->first();
    }

    public static function raw(string $referentialCode, ?string $atDate = null): mixed
    {
        $value = self::value($referentialCode, $atDate);
        return $value?->value_json;
    }

    public static function listActive(string $family, ?string $atDate = null): array
    {
        $date = $atDate ? CarbonImmutable::parse($atDate) : CarbonImmutable::now();

        return ReferentialValue::query()
            ->whereHas('referential', fn ($q) => $q->where('family', $family))
            ->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            })
            ->where('status', 'active')
            ->with('referential')
            ->get()
            ->all();
    }

    /**
     * RG-F42-04 + CT-F42-05 : vérifie qu'aucune période active ne chevauche
     * la nouvelle fenêtre [from, to] pour la même donnée (code + scope).
     *
     * @throws RuntimeException si un chevauchement est détecté.
     */
    public static function assertNoOverlap(
        string $referentialId,
        string $code,
        ?array $scope,
        CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?string $excludeValueId = null
    ): void {
        $scopeHash = json_encode($scope ?? []);

        $query = ReferentialValue::where('referential_id', $referentialId)
            ->where('code', $code)
            ->whereIn('status', ['active', 'scheduled']);

        if ($excludeValueId) {
            $query->where('id', '!=', $excludeValueId);
        }

        $others = $query->get()->filter(function ($v) use ($scopeHash) {
            return json_encode($v->scope_json ?? []) === $scopeHash;
        });

        foreach ($others as $other) {
            $otherFrom = CarbonImmutable::parse($other->effective_from);
            $otherTo = $other->effective_to ? CarbonImmutable::parse($other->effective_to) : null;

            $overlapping = true;
            if ($to && $otherFrom->gt($to)) {
                $overlapping = false;
            }
            if ($otherTo && $from->gt($otherTo)) {
                $overlapping = false;
            }

            if ($overlapping) {
                $otherPeriod = $otherFrom->format('d/m/Y') . ' → ' .
                    ($otherTo ? $otherTo->format('d/m/Y') : '∞');
                throw new RuntimeException(
                    "CT-F42-05 : chevauchement de périodes détecté avec la valeur en vigueur du {$otherPeriod} (même code et même portée)."
                );
            }
        }
    }

    /**
     * Crée une nouvelle version d'une valeur référentielle.
     * - CT-F42-07 : refuse l'update d'une valeur ayant pris effet → nouvelle version obligatoire.
     * - Clôt l'ancienne version à la veille du nouveau effective_from (RG-F42-05).
     * - Crée la nouvelle version.
     * - Vérifie qu'aucun chevauchement n'existe (RG-F42-04).
     * - Notifie propriétaire + gestionnaires (notif CDC #1).
     */
    public static function updateValue(
        ReferentialValue $currentValue,
        array $newData,
        string $motif,
        string $effectiveFrom,
        ?string $justificatifPath = null,
        ?string $changedBy = null,
        ?string $retroactiveCorrectionMotif = null
    ): ReferentialValue {
        $from = CarbonImmutable::parse($effectiveFrom)->startOfDay();
        $today = CarbonImmutable::today();

        // RG-F42-08 : rétroactif accepté uniquement si motif de correction fourni.
        if ($from->lt($today) && empty($retroactiveCorrectionMotif)) {
            throw new RuntimeException(
                "CT-F42-06 : date d'effet rétroactive refusée (RG-F42-08). Un motif de correction documenté est requis."
            );
        }

        // Chevauchement.
        $to = isset($newData['effective_to']) ? CarbonImmutable::parse($newData['effective_to'])->startOfDay() : null;
        self::assertNoOverlap(
            $currentValue->referential_id,
            $currentValue->code,
            $newData['scope_json'] ?? $currentValue->scope_json,
            $from,
            $to,
            $currentValue->id
        );

        return DB::transaction(function () use ($currentValue, $newData, $motif, $from, $justificatifPath, $changedBy, $retroactiveCorrectionMotif) {
            // 1. Snapshot avant modification.
            ReferentialValueVersion::create([
                'referential_value_id' => $currentValue->id,
                'version_data' => $currentValue->toArray(),
                'changed_by' => $changedBy,
                'changed_at' => now(),
                'change_type' => 'update',
                'motif' => $retroactiveCorrectionMotif
                    ? "[CORRECTION RÉTROACTIVE] {$motif} — Motif correction : {$retroactiveCorrectionMotif}"
                    : $motif,
            ]);

            // 2. Clôture de la valeur courante la veille du nouveau effective_from.
            $currentValue->update([
                'effective_to' => $from->subDay(),
                'status' => 'expired',
            ]);

            // 3. Création de la nouvelle valeur.
            $newRow = ReferentialValue::create(array_merge($newData, [
                'referential_id' => $currentValue->referential_id,
                'code' => $currentValue->code,
                'status' => $from->isPast() || $from->isToday() ? 'active' : 'scheduled',
                'effective_from' => $from,
                'motif' => $motif,
                'justificatif_path' => $justificatifPath,
                'created_by' => $changedBy,
            ]));

            // CDC Notif #1 : valeur modifiée → propriétaire métier + gestionnaires.
            self::notifyValueChanged($newRow, 'update');

            return $newRow;
        });
    }

    public static function deactivate(
        ReferentialValue $value,
        string $motif,
        ?string $changedBy = null
    ): void {
        DB::transaction(function () use ($value, $motif, $changedBy) {
            ReferentialValueVersion::create([
                'referential_value_id' => $value->id,
                'version_data' => $value->toArray(),
                'changed_by' => $changedBy,
                'changed_at' => now(),
                'change_type' => 'deactivate',
                'motif' => $motif,
            ]);

            $value->update([
                'status' => 'inactive',
                'effective_to' => now()->toDateString(),
                'inactivated_by' => $changedBy,
                'inactivated_at' => now(),
                'motif' => $motif,
            ]);

            self::notifyValueChanged($value->fresh(), 'deactivate');
        });
    }

    /**
     * Commande planifiée : passe status 'scheduled' → 'active' et 'active' → 'expired'
     * en fonction de effective_from/effective_to. Notifie à l'entrée en vigueur (CDC notif #2).
     */
    public static function applyDailyTransitions(): array
    {
        $today = CarbonImmutable::today();

        $toActivate = ReferentialValue::where('status', 'scheduled')
            ->where('effective_from', '<=', $today)
            ->get();

        foreach ($toActivate as $v) {
            $v->update(['status' => 'active']);
            self::notifyValueChanged($v->fresh(), 'enter_force');
        }

        $expired = ReferentialValue::where('status', 'active')
            ->whereNotNull('effective_to')
            ->where('effective_to', '<', $today)
            ->update(['status' => 'expired']);

        return ['activated' => $toActivate->count(), 'expired' => $expired];
    }

    /**
     * CDC Notifs #1 (changement) et #2 (entrée en vigueur).
     * Destinataires : propriétaire métier + gestionnaires concernés.
     */
    protected static function notifyValueChanged(ReferentialValue $value, string $event): void
    {
        $referential = $value->referential;
        if (!$referential) {
            return;
        }

        [$title, $type, $body] = match ($event) {
            'enter_force' => [
                'Valeur référentielle entrée en vigueur',
                'f42.value_entered_force',
                "La valeur {$value->code} du référentiel {$referential->code} est en vigueur depuis le " . $value->effective_from->format('d/m/Y') . '.',
            ],
            'deactivate' => [
                'Valeur référentielle inactivée',
                'f42.value_deactivated',
                "La valeur {$value->code} du référentiel {$referential->code} a été inactivée.",
            ],
            default => [
                'Valeur référentielle modifiée',
                'f42.value_changed',
                "Nouvelle version de {$value->code} ({$referential->code}) effective à partir du " . $value->effective_from->format('d/m/Y') . '.',
            ],
        };

        $recipients = self::resolveRecipients($referential, $value);
        if (empty($recipients)) {
            return;
        }

        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: $recipients,
            type: $type,
            title: $title,
            body: $body,
            data: [
                'referential_id' => $referential->id,
                'referential_code' => $referential->code,
                'value_id' => $value->id,
                'value_code' => $value->code,
                'event' => $event,
                'url' => url("/f42/{$referential->id}"),
            ],
        );
    }

    /**
     * Mapping propriétaire métier → rôles destinataires.
     */
    protected static function resolveRecipients(Referential $referential, ReferentialValue $value): array
    {
        $owner = strtoupper((string) ($value->owner_metier ?: $referential->owner_direction ?: ''));

        $roles = ['admin_sodeci', 'admin_fonctionnel'];

        $map = [
            'DBCG' => ['agent_dbcg', 'validateur_dbcg'],
            'DFC' => ['agent_dfc', 'validateur_dfc'],
            'DLA' => ['agent_dla', 'validateur_dla'],
            'DCGFL' => ['agent_dcgfl', 'validateur_dcgfl'],
            'DAS' => ['agent_das'],
        ];

        if (isset($map[$owner])) {
            $roles = array_merge($roles, $map[$owner]);
        }

        return array_values(array_unique($roles));
    }
}
