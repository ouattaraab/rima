<?php

namespace App\Domain\Fuel\Services;

use App\Domain\Fuel\Models\FuelRecord;
use App\Domain\Fuel\Models\FuelQuota;
use Illuminate\Support\Facades\DB;

class FuelService
{
    /**
     * Statistiques globales pour la période.
     */
    public function getStats(array $filters = []): array
    {
        $query = FuelRecord::validated();

        if (!empty($filters['from']) && !empty($filters['to'])) {
            $query->inPeriod($filters['from'], $filters['to']);
        }

        if (!empty($filters['direction_id'])) {
            $query->whereHas('vehicle', function ($q) use ($filters) {
                $q->where('structure_ci', 'like', $filters['direction_id'] . '%');
            });
        }

        $stats = $query->selectRaw('
            COUNT(*) as total_records,
            COALESCE(SUM(quantity_liters), 0) as total_liters,
            COALESCE(SUM(total_cost), 0) as total_cost,
            COALESCE(AVG(quantity_liters), 0) as avg_liters_per_fill,
            COALESCE(AVG(total_cost), 0) as avg_cost_per_fill
        ')->first();

        // L/100km moyen (uniquement pour les enregistrements avec kilométrage)
        $avgConsumption = $this->getAverageConsumption($filters);

        return [
            'total_records' => $stats->total_records,
            'total_liters' => round($stats->total_liters, 2),
            'total_cost' => round($stats->total_cost, 2),
            'avg_liters_per_fill' => round($stats->avg_liters_per_fill, 2),
            'avg_cost_per_fill' => round($stats->avg_cost_per_fill, 2),
            'avg_consumption_rate' => $avgConsumption,
        ];
    }

    /**
     * Consommation moyenne L/100km.
     */
    public function getAverageConsumption(array $filters = []): ?float
    {
        $records = FuelRecord::validated()
            ->whereNotNull('mileage_at_fill')
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->orderBy('vehicle_id')
            ->orderBy('fill_date')
            ->get(['id', 'vehicle_id', 'quantity_liters', 'mileage_at_fill', 'fill_date']);

        $rates = [];
        $prevByVehicle = [];

        foreach ($records as $record) {
            $vid = $record->vehicle_id;
            if (isset($prevByVehicle[$vid])) {
                $kmDiff = $record->mileage_at_fill - $prevByVehicle[$vid]->mileage_at_fill;
                if ($kmDiff > 0) {
                    $rates[] = ($record->quantity_liters / $kmDiff) * 100;
                }
            }
            $prevByVehicle[$vid] = $record;
        }

        if (empty($rates)) {
            return null;
        }

        return round(array_sum($rates) / count($rates), 2);
    }

    /**
     * Consommation par type de carburant.
     */
    public function getByFuelType(array $filters = []): array
    {
        return FuelRecord::validated()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('fuel_types', 'fuel_records.fuel_type_id', '=', 'fuel_types.id')
            ->groupBy('fuel_types.name')
            ->selectRaw('fuel_types.name, SUM(quantity_liters) as total_liters, SUM(total_cost) as total_cost, COUNT(*) as count')
            ->orderByDesc('total_liters')
            ->get()
            ->toArray();
    }

    /**
     * Consommation par source.
     */
    public function getBySource(array $filters = []): array
    {
        return FuelRecord::validated()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->groupBy('source')
            ->selectRaw('source, SUM(quantity_liters) as total_liters, SUM(total_cost) as total_cost, COUNT(*) as count')
            ->orderByDesc('total_cost')
            ->get()
            ->toArray();
    }

    /**
     * Top N véhicules consommateurs.
     */
    public function getTopVehicles(int $limit = 10, array $filters = []): array
    {
        return FuelRecord::validated()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'fuel_records.vehicle_id', '=', 'vehicles.id')
            ->groupBy('vehicles.id', 'vehicles.registration_number', 'vehicles.brand', 'vehicles.model')
            ->selectRaw('
                vehicles.id,
                vehicles.registration_number,
                vehicles.brand,
                vehicles.model,
                SUM(fuel_records.quantity_liters) as total_liters,
                SUM(fuel_records.total_cost) as total_cost,
                COUNT(*) as fill_count
            ')
            ->orderByDesc('total_cost')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Tendance mensuelle des coûts.
     */
    public function getCostTrends(array $filters = []): array
    {
        return FuelRecord::validated()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->selectRaw("
                DATE_FORMAT(fill_date, '%Y-%m') as month,
                SUM(quantity_liters) as total_liters,
                SUM(total_cost) as total_cost,
                COUNT(*) as count
            ")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    /**
     * Consommation par direction (via structure du véhicule).
     */
    public function getByDirection(array $filters = []): array
    {
        return FuelRecord::validated()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'fuel_records.vehicle_id', '=', 'vehicles.id')
            ->join('structures', 'vehicles.structure_ci', '=', 'structures.code')
            ->join('directions', 'structures.direction_id', '=', 'directions.id')
            ->groupBy('directions.id', 'directions.name', 'directions.code')
            ->selectRaw('
                directions.id,
                directions.name,
                directions.code,
                SUM(fuel_records.quantity_liters) as total_liters,
                SUM(fuel_records.total_cost) as total_cost,
                COUNT(*) as count
            ')
            ->orderByDesc('total_cost')
            ->get()
            ->toArray();
    }

    /**
     * Alertes de dépassement de quota.
     */
    public function getQuotaAlerts(): array
    {
        $quotas = FuelQuota::where('period_end', '>=', now())->get();
        $alerts = [];

        foreach ($quotas as $quota) {
            if ($quota->usage_percentage >= 80) {
                $alerts[] = [
                    'quota' => $quota,
                    'usage' => $quota->usage,
                    'percentage' => $quota->usage_percentage,
                    'level' => $quota->alert_level,
                ];
            }
        }

        return $alerts;
    }

    /**
     * Détection d'anomalies : consommation >2x la moyenne du type de véhicule.
     */
    public function detectAnomalies(array $filters = []): array
    {
        // Moyenne par catégorie de véhicule
        $avgByCategory = FuelRecord::validated()
            ->whereNotNull('mileage_at_fill')
            ->join('vehicles', 'fuel_records.vehicle_id', '=', 'vehicles.id')
            ->groupBy('vehicles.category')
            ->selectRaw('vehicles.category, AVG(fuel_records.quantity_liters) as avg_qty')
            ->pluck('avg_qty', 'category')
            ->toArray();

        // Records récents avec quantité anormalement élevée
        $anomalies = [];
        $recentRecords = FuelRecord::validated()
            ->with('vehicle')
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->orderByDesc('fill_date')
            ->limit(500)
            ->get();

        foreach ($recentRecords as $record) {
            $category = $record->vehicle->category ?? 'default';
            $avg = $avgByCategory[$category] ?? null;

            if ($avg && $record->quantity_liters > ($avg * 2)) {
                $anomalies[] = [
                    'record' => $record,
                    'avg_category' => round($avg, 2),
                    'ratio' => round($record->quantity_liters / $avg, 1),
                ];
            }
        }

        return $anomalies;
    }
}
