<?php

namespace App\Domain\Maintenance\Services;

use App\Domain\Maintenance\Models\MaintenanceOrder;
use Illuminate\Support\Facades\DB;

class MaintenanceService
{
    /**
     * Statistiques globales pour la periode.
     */
    public function getStats(array $filters = []): array
    {
        $query = MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled']);

        if (!empty($filters['from']) && !empty($filters['to'])) {
            $query->inPeriod($filters['from'], $filters['to']);
        }

        if (!empty($filters['direction_id'])) {
            $query->whereHas('vehicle', function ($q) use ($filters) {
                $q->where('structure_ci', 'like', $filters['direction_id'] . '%');
            });
        }

        $stats = $query->selectRaw('
            COUNT(*) as total_orders,
            COALESCE(SUM(actual_cost), 0) as actual_cost,
            COALESCE(AVG(actual_cost), 0) as avg_cost,
            COALESCE(AVG(DATEDIFF(COALESCE(actual_completion, CURDATE()), entry_date)), 0) as avg_duration
        ')->first();

        // Ratio preventif
        $totalNonDraft = MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->count();

        $preventiveCount = MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->where('type', 'preventive')
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->count();

        $preventiveRatio = $totalNonDraft > 0 ? round(($preventiveCount / $totalNonDraft) * 100, 1) : 0;

        return [
            'total_orders' => $stats->total_orders,
            'actual_cost' => round($stats->actual_cost, 2),
            'avg_cost' => round($stats->avg_cost, 2),
            'avg_duration' => round($stats->avg_duration, 1),
            'preventive_ratio' => $preventiveRatio,
        ];
    }

    /**
     * Repartition par type (preventive / corrective).
     */
    public function getByType(array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->groupBy('type')
            ->selectRaw('type, COUNT(*) as count, COALESCE(SUM(actual_cost), 0) as actual_cost')
            ->orderByDesc('count')
            ->get()
            ->toArray();
    }

    /**
     * Repartition par categorie.
     */
    public function getByCategory(array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->groupBy('category')
            ->selectRaw('category, COUNT(*) as count, COALESCE(SUM(actual_cost), 0) as actual_cost')
            ->orderByDesc('actual_cost')
            ->get()
            ->toArray();
    }

    /**
     * Tendance mensuelle des couts.
     */
    public function getCostTrends(array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->selectRaw("
                DATE_FORMAT(entry_date, '%Y-%m') as month,
                COALESCE(SUM(actual_cost), 0) as actual_cost,
                COUNT(*) as count
            ")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    /**
     * Top N vehicules par cout total de maintenance.
     */
    public function getTopVehicles(int $limit = 10, array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'maintenance_orders.vehicle_id', '=', 'vehicles.id')
            ->groupBy('vehicles.id', 'vehicles.registration_number', 'vehicles.brand', 'vehicles.model')
            ->selectRaw('
                vehicles.id,
                vehicles.registration_number,
                vehicles.brand,
                vehicles.model,
                SUM(maintenance_orders.actual_cost) as actual_cost,
                COUNT(*) as order_count
            ')
            ->orderByDesc('actual_cost')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Statistiques par garage (nombre, cout moyen, duree moyenne).
     */
    public function getByGarage(array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('garages', 'maintenance_orders.garage_id', '=', 'garages.id')
            ->groupBy('garages.id', 'garages.name', 'garages.type')
            ->selectRaw('
                garages.id,
                garages.name,
                garages.type,
                COUNT(*) as count,
                COALESCE(AVG(maintenance_orders.actual_cost), 0) as avg_cost,
                COALESCE(AVG(DATEDIFF(COALESCE(maintenance_orders.actual_completion, CURDATE()), maintenance_orders.entry_date)), 0) as avg_days
            ')
            ->orderByDesc('count')
            ->get()
            ->toArray();
    }

    /**
     * Repartition par direction (via structure du vehicule).
     */
    public function getByDirection(array $filters = []): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'maintenance_orders.vehicle_id', '=', 'vehicles.id')
            ->join('structures', 'vehicles.structure_ci', '=', 'structures.code')
            ->join('directions', 'structures.direction_id', '=', 'directions.id')
            ->groupBy('directions.id', 'directions.name', 'directions.code')
            ->selectRaw('
                directions.id,
                directions.name,
                directions.code,
                COALESCE(SUM(maintenance_orders.actual_cost), 0) as actual_cost,
                COUNT(*) as count
            ')
            ->orderByDesc('actual_cost')
            ->get()
            ->toArray();
    }

    /**
     * Statistiques d'immobilisation (duree moyenne entre entree et completion).
     */
    public function getImmobilizationStats(array $filters = []): array
    {
        $query = MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']));

        $stats = $query->selectRaw('
            COALESCE(AVG(DATEDIFF(COALESCE(actual_completion, CURDATE()), entry_date)), 0) as avg_days,
            COALESCE(MIN(DATEDIFF(COALESCE(actual_completion, CURDATE()), entry_date)), 0) as min_days,
            COALESCE(MAX(DATEDIFF(COALESCE(actual_completion, CURDATE()), entry_date)), 0) as max_days,
            COUNT(*) as total
        ')->first();

        return [
            'avg_days' => round($stats->avg_days, 1),
            'min_days' => (int) $stats->min_days,
            'max_days' => (int) $stats->max_days,
            'total' => $stats->total,
        ];
    }

    /**
     * Ordres en retard (date estimee depassee, non termines/annules).
     */
    public function getOverdueOrders(): array
    {
        return MaintenanceOrder::query()
            ->whereNotIn('maintenance_orders.status', ['completed', 'cancelled'])
            ->whereNotNull('estimated_completion')
            ->where('estimated_completion', '<', now()->toDateString())
            ->with(['vehicle:id,registration_number,brand,model', 'garage:id,name'])
            ->orderBy('estimated_completion')
            ->get()
            ->toArray();
    }
}
