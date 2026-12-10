<?php

namespace Database\Seeders\Phase2;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Lot 1 F02 - RG-F02-01 : seed des valeurs composite PRM-02
 * (duree theorique d'utilisation par direction x type de contrat).
 *
 * Clef interne : {DIRECTION}_{CONTRACT_TYPE} (snake_case upper).
 * Les cles sont normalisees par PrmResolver::normalizeKeyPart() :
 *   - "Direction Generale" -> DG
 *   - "Sous contrat" -> CONTRAT
 *   - "Flotte" -> FLOTTE
 *
 * Idempotent : chaque valeur unique sur (referential_id, code, effective_from).
 */
class F02RenewalPrmSeeder extends Seeder
{
    public function run(): void
    {
        $referential = Referential::where('code', 'PRM-02')->first();
        if (!$referential) {
            $this->command?->warn('Referential PRM-02 introuvable : skip F02RenewalPrmSeeder.');
            return;
        }

        $date = '2026-01-01';

        // Matrice realiste (en mois) :
        //   Flotte Direction Generale = 48 mois (renouvellement rapide des vehicules de fonction)
        //   Flotte Autres directions = 60 mois (standard)
        //   Contrat (VSC / Sous contrat) toutes directions = 36 mois (duree de bail)
        $matrix = [
            // DIRECTION => [FLOTTE, CONTRAT]
            'DG'     => ['FLOTTE' => 48, 'CONTRAT' => 36],
            'DBCG'   => ['FLOTTE' => 60, 'CONTRAT' => 36],
            'DLA'    => ['FLOTTE' => 60, 'CONTRAT' => 36],
            'DFC'    => ['FLOTTE' => 60, 'CONTRAT' => 36],
            'DCGFL'  => ['FLOTTE' => 60, 'CONTRAT' => 36],
            'AUTRES' => ['FLOTTE' => 60, 'CONTRAT' => 36],
        ];

        $created = 0;

        foreach ($matrix as $dir => $byContract) {
            foreach ($byContract as $contract => $months) {
                $code = "{$dir}_{$contract}";
                $label = "Duree theorique - {$dir} / {$contract}";

                $exists = ReferentialValue::query()
                    ->where('referential_id', $referential->id)
                    ->where('code', $code)
                    ->where('effective_from', $date)
                    ->exists();

                if ($exists) {
                    continue;
                }

                ReferentialValue::create([
                    'referential_id'  => $referential->id,
                    'code'            => $code,
                    'label'           => $label,
                    'value_json'      => ['value' => $months, 'unit' => 'mois'],
                    'scope_json'      => ['direction' => $dir, 'contract_type' => $contract],
                    'status'          => 'active',
                    'effective_from'  => $date,
                    'motif'           => 'Lot 1 F02 - RG-F02-01 PRM-02 composite direction x contrat',
                ]);
                $created++;
            }
        }

        $this->command?->info("Lot 1 F02 : {$created} valeurs PRM-02 composites creees.");
    }
}
