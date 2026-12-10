<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\OrderLine;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\VehicleGrid\Models\GridModel;

/**
 * F07 - RG-F07-04 : compare les caracteristiques livrees reelles
 * aux caracteristiques commandees et a celles de la grille actuelle.
 *
 * Retourne un rapport JSON (stocke dans deliveries.conformity_variances)
 * avec le niveau d'ecart par champ (match / minor / major / blocker).
 */
class ConformityCheckService
{
    /**
     * Champs techniques comparables entre reel / commande / grille.
     * Clefs = nom du champ "real" (dans `deliveries.real_characteristics` ou colonne dediee),
     * Valeurs = nom cible dans `grid_models.technical_specs` (JSON).
     */
    protected const COMPARABLE_FIELDS = [
        'chassis_number' => 'chassis_prefix',
        'engine_number' => 'engine_prefix',
        'color' => 'color',
        'energy_type' => 'energy',
        'seats_count' => 'seats',
        'engine_displacement' => 'engine_displacement',
        'transmission' => 'transmission',
        'fuel_type' => 'fuel_type',
    ];

    /**
     * Champs considérés comme "bloquants" si écart detecte.
     * Les autres sont au plus "major".
     */
    protected const BLOCKER_FIELDS = ['chassis_number', 'engine_number'];

    /**
     * Génère un rapport de conformité à partir d'une delivery.
     *
     * @return array {
     *   has_blocker: bool,
     *   has_major: bool,
     *   has_minor: bool,
     *   variances: array<string, array{real: mixed, ordered: mixed, grid: mixed, severity: string}>,
     * }
     */
    public function check(Delivery $delivery): array
    {
        $programLine = $delivery->programLine;

        $orderLine = OrderLine::where('program_line_id', $programLine?->id)->first();
        $orderedModelCode = $orderLine?->model_code;
        $budgetedModelCode = $programLine?->budgeted_model_code;

        $orderedModel = $orderedModelCode ? GridModel::where('code', $orderedModelCode)->first() : null;
        $gridModel = $budgetedModelCode ? GridModel::where('code', $budgetedModelCode)->first() : null;

        $real = array_merge(
            (array) ($delivery->real_characteristics ?? []),
            [
                'chassis_number' => $delivery->chassis_number,
                'engine_number' => $delivery->engine_number,
                'color' => $delivery->color_received,
                'energy_type' => $delivery->energy_type,
            ]
        );

        $orderedSpecs = (array) ($orderedModel?->technical_specs ?? []);
        $gridSpecs = (array) ($gridModel?->technical_specs ?? []);

        $variances = [];
        $hasBlocker = false;
        $hasMajor = false;
        $hasMinor = false;

        foreach (self::COMPARABLE_FIELDS as $realKey => $specKey) {
            $realValue = $real[$realKey] ?? null;
            $orderedValue = $orderedSpecs[$specKey] ?? null;
            $gridValue = $gridSpecs[$specKey] ?? null;

            if ($realValue === null && $orderedValue === null && $gridValue === null) {
                continue;
            }

            $severity = $this->classify($realKey, $realValue, $orderedValue, $gridValue);
            if ($severity === 'match') {
                continue;
            }

            $variances[$realKey] = [
                'real' => $realValue,
                'ordered' => $orderedValue,
                'grid' => $gridValue,
                'severity' => $severity,
            ];

            if ($severity === 'blocker') {
                $hasBlocker = true;
            } elseif ($severity === 'major') {
                $hasMajor = true;
            } else {
                $hasMinor = true;
            }
        }

        return [
            'has_blocker' => $hasBlocker,
            'has_major' => $hasMajor,
            'has_minor' => $hasMinor,
            'variances' => $variances,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Classe l'ecart par severite.
     */
    protected function classify(string $field, mixed $real, mixed $ordered, mixed $grid): string
    {
        $norm = static fn($v) => is_string($v) ? strtolower(trim($v)) : $v;
        $r = $norm($real);
        $o = $norm($ordered);
        $g = $norm($grid);

        // Chassis et engine_number : prefix match sur grid (on tolere), match exact sur ordered.
        if ($field === 'chassis_number' || $field === 'engine_number') {
            if ($o !== null && $r !== null && $r !== $o) {
                return 'blocker';
            }
            return 'match';
        }

        // RG-F07-04 : match si égal à ordered OU à grid
        $matchesOrdered = $o === null || $r === $o;
        $matchesGrid = $g === null || $r === $g;

        if ($matchesOrdered && $matchesGrid) {
            return 'match';
        }
        // Livré conforme au commandé mais diffère de la grille actuelle : minor
        if ($matchesOrdered && !$matchesGrid) {
            return 'minor';
        }
        if (in_array($field, self::BLOCKER_FIELDS, true)) {
            return 'blocker';
        }
        return 'major';
    }
}
