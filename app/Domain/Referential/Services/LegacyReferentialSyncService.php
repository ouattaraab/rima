<?php

namespace App\Domain\Referential\Services;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Phase B - Option B Phase 1 : synchronisation automatique
 * des tables legacy (brands, colors, structures...) vers F42.
 *
 * Objectif : maintenir F42 comme source unifiee sans casser
 * le fonctionnement existant du legacy. Idempotent, upsert.
 *
 * Usage :
 *   - Observer : cf. SyncsToF42Observer
 *   - Backfill : cf. BackfillLegacyToF42Command
 */
class LegacyReferentialSyncService
{
    /**
     * Synchronise une ligne legacy vers une ReferentialValue F42.
     * Recherche en priorite par value_json->legacy_id (stable aux renommages),
     * fallback par code. Upsert : met a jour ou cree.
     *
     * @param string      $referentialCode Code F42 cible (ex: 'VEH-13' pour Couleurs)
     * @param string      $valueCode       Code business (ex: 'ROUGE') - peut changer au renommage
     * @param string      $label           Libelle lisible (ex: 'Rouge')
     * @param array       $valueJson       Payload. DOIT contenir 'legacy_id' pour la stabilite.
     * @param array|null  $scopeJson       Scope hierarchique optionnel (ex: {brand_code: 'PEUGEOT'})
     * @param bool        $active          Statut cible (false = inactive)
     */
    public function upsert(
        string $referentialCode,
        string $valueCode,
        string $label,
        array $valueJson,
        ?array $scopeJson = null,
        bool $active = true,
    ): ?ReferentialValue {
        $referential = Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            Log::warning("LegacyReferentialSync: referential {$referentialCode} introuvable, skip.");
            return null;
        }

        return DB::transaction(function () use ($referential, $valueCode, $label, $valueJson, $scopeJson, $active) {
            $legacyId = $valueJson['legacy_id'] ?? null;

            $query = ReferentialValue::where('referential_id', $referential->id);

            // 1. Lookup prioritaire : legacy_id (stable aux renommages)
            $existing = null;
            if ($legacyId) {
                $existing = (clone $query)
                    ->whereJsonContains('value_json->legacy_id', $legacyId)
                    ->orderByDesc('effective_from')
                    ->first();
            }

            // 2. Fallback : code business (pour les valeurs seedees sans legacy_id)
            if (!$existing) {
                $existing = $query
                    ->where('code', $valueCode)
                    ->orderByDesc('effective_from')
                    ->first();
            }

            $targetStatus = $active ? 'active' : 'inactive';

            if ($existing) {
                $changed = $existing->label !== $label
                    || $existing->code !== $valueCode
                    || $existing->value_json !== $valueJson
                    || $existing->scope_json !== $scopeJson
                    || $existing->status !== $targetStatus;

                if (!$changed) {
                    return $existing;
                }

                $existing->update([
                    'code' => $valueCode,
                    'label' => $label,
                    'value_json' => $valueJson,
                    'scope_json' => $scopeJson,
                    'status' => $targetStatus,
                ]);

                $this->snapshotVersion($existing, 'update', 'Synchronisation automatique legacy -> F42.');
                return $existing;
            }

            $value = ReferentialValue::create([
                'referential_id' => $referential->id,
                'code' => $valueCode,
                'label' => $label,
                'value_json' => $valueJson,
                'scope_json' => $scopeJson,
                'status' => $targetStatus,
                'effective_from' => CarbonImmutable::now()->startOfDay()->toDateString(),
                'motif' => 'Creation automatique (sync legacy -> F42).',
                'created_by' => auth()->id(),
            ]);

            $this->snapshotVersion($value, 'create', 'Creation initiale (sync legacy -> F42).');
            return $value;
        });
    }

    /**
     * Desactive une ReferentialValue F42 (sans la supprimer).
     * Accepte soit le code business, soit le legacy_id pour un lookup stable.
     */
    public function inactivate(string $referentialCode, string $valueCode, ?string $legacyId = null): void
    {
        $referential = Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            return;
        }

        $value = null;
        if ($legacyId) {
            $value = ReferentialValue::where('referential_id', $referential->id)
                ->whereJsonContains('value_json->legacy_id', $legacyId)
                ->first();
        }
        if (!$value) {
            $value = ReferentialValue::where('referential_id', $referential->id)
                ->where('code', $valueCode)
                ->first();
        }

        if (!$value || $value->status === 'inactive') {
            return;
        }

        $value->update([
            'status' => 'inactive',
            'inactivated_at' => now(),
            'inactivated_by' => auth()->id(),
        ]);

        $this->snapshotVersion($value, 'deactivate', 'Desactivation automatique (sync legacy -> F42).');
    }

    /**
     * Normalise un nom en code business stable (slug uppercase).
     * Ex: "Peugeot 208" -> "PEUGEOT_208"
     */
    public function slugify(string $name): string
    {
        return Str::upper(Str::slug($name, '_'));
    }

    private function snapshotVersion(ReferentialValue $value, string $changeType, string $motif): void
    {
        ReferentialValueVersion::create([
            'referential_value_id' => $value->id,
            'version_data' => $value->only([
                'code', 'label', 'value_json', 'scope_json', 'status',
                'effective_from', 'effective_to',
            ]),
            'changed_by' => auth()->id(),
            'changed_at' => now(),
            'change_type' => $changeType,
            'motif' => $motif,
        ]);
    }
}
