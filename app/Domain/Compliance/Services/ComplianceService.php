<?php

namespace App\Domain\Compliance\Services;

use App\Domain\Compliance\Models\ComplianceAlert;
use App\Domain\Compliance\Models\Violation;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class ComplianceService
{
    /**
     * Scan vehicles and generate/update compliance alerts.
     */
    public function generateAlerts(): int
    {
        $vehicles = Vehicle::whereIn('vehicles.form_status', ['synchronized', 'validated'])->get();
        $alertsCreated = 0;

        foreach ($vehicles as $vehicle) {
            // --- Insurance expiry ---
            if ($vehicle->insurance_end_date) {
                $daysRemaining = now()->startOfDay()->diffInDays($vehicle->insurance_end_date, false);
                $severity = $this->calculateSeverity((int) $daysRemaining);

                ComplianceAlert::updateOrCreate(
                    ['vehicle_id' => $vehicle->id, 'alert_type' => 'insurance_expiry', 'is_resolved' => false],
                    [
                        'severity' => $severity,
                        'title' => 'Expiration assurance - ' . $vehicle->registration_number,
                        'message' => "L'assurance du vehicule {$vehicle->registration_number} expire le {$vehicle->insurance_end_date->format('d/m/Y')}.",
                        'expiry_date' => $vehicle->insurance_end_date,
                        'days_remaining' => (int) $daysRemaining,
                    ]
                );
                $alertsCreated++;
            }

            // --- Technical inspection expiry (exclude Moto) ---
            if ($vehicle->technical_inspection_date && $vehicle->vehicle_type !== 'Moto') {
                $inspectionExpiry = $vehicle->technical_inspection_date->copy()->addYear();
                $daysRemaining = now()->startOfDay()->diffInDays($inspectionExpiry, false);
                $severity = $this->calculateSeverity((int) $daysRemaining);

                ComplianceAlert::updateOrCreate(
                    ['vehicle_id' => $vehicle->id, 'alert_type' => 'inspection_expiry', 'is_resolved' => false],
                    [
                        'severity' => $severity,
                        'title' => 'Expiration controle technique - ' . $vehicle->registration_number,
                        'message' => "Le controle technique du vehicule {$vehicle->registration_number} expire le {$inspectionExpiry->format('d/m/Y')}.",
                        'expiry_date' => $inspectionExpiry,
                        'days_remaining' => (int) $daysRemaining,
                    ]
                );
                $alertsCreated++;
            }
        }

        // Clean up old resolved alerts (older than 90 days)
        ComplianceAlert::where('is_resolved', true)
            ->where('resolved_at', '<', now()->subDays(90))
            ->delete();

        return $alertsCreated;
    }

    /**
     * Calculate severity based on days remaining.
     */
    private function calculateSeverity(int $daysRemaining): string
    {
        if ($daysRemaining < 0) return 'expired';
        if ($daysRemaining <= 7) return 'critical';
        if ($daysRemaining <= 30) return 'critical';
        if ($daysRemaining <= 60) return 'warning';
        return 'info';
    }

    /**
     * Get upcoming expirations within N days.
     */
    public function getUpcomingExpirations(int $days = 60)
    {
        return ComplianceAlert::with('vehicle')
            ->unresolved()
            ->whereBetween('compliance_alerts.days_remaining', [0, $days])
            ->orderBy('compliance_alerts.days_remaining')
            ->get();
    }

    /**
     * Get expired alerts (days_remaining < 0, unresolved).
     */
    public function getExpired()
    {
        return ComplianceAlert::with('vehicle')
            ->unresolved()
            ->where('compliance_alerts.days_remaining', '<', 0)
            ->orderBy('compliance_alerts.days_remaining')
            ->get();
    }

    /**
     * Get alerts summary by severity.
     */
    public function getAlertsSummary(): array
    {
        return ComplianceAlert::unresolved()
            ->selectRaw('compliance_alerts.severity, COUNT(*) as count')
            ->groupBy('compliance_alerts.severity')
            ->pluck('count', 'severity')
            ->toArray();
    }

    /**
     * Get violation statistics.
     */
    public function getViolationStats(array $filters = []): array
    {
        $query = Violation::query();

        if (!empty($filters['from']) && !empty($filters['to'])) {
            $query->inPeriod($filters['from'], $filters['to']);
        }

        if (!empty($filters['direction_id'])) {
            $query->whereHas('vehicle', function ($q) use ($filters) {
                $q->where('structure_ci', 'like', $filters['direction_id'] . '%');
            });
        }

        $stats = $query->selectRaw('
            COUNT(*) as total_violations,
            COALESCE(SUM(violations.fine_amount), 0) as total_fines,
            COALESCE(SUM(violations.paid_amount), 0) as total_paid,
            COALESCE(SUM(violations.fine_amount) - SUM(violations.paid_amount), 0) as total_unpaid
        ')->first();

        $byType = Violation::query()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->selectRaw('violations.type, COUNT(*) as count, COALESCE(SUM(violations.fine_amount), 0) as total_fines')
            ->groupBy('violations.type')
            ->orderByDesc('count')
            ->get()
            ->toArray();

        return [
            'total_violations' => $stats->total_violations,
            'total_fines' => round($stats->total_fines, 2),
            'total_paid' => round($stats->total_paid, 2),
            'total_unpaid' => round($stats->total_unpaid, 2),
            'by_type' => $byType,
        ];
    }

    /**
     * Get violation trends (monthly).
     */
    public function getViolationTrends(array $filters = []): array
    {
        return Violation::query()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->selectRaw("
                DATE_FORMAT(violations.violation_date, '%Y-%m') as month,
                COUNT(*) as count,
                COALESCE(SUM(violations.fine_amount), 0) as total_fines
            ")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    /**
     * Get top offenders (vehicles with most violations).
     */
    public function getTopOffenders(int $limit = 10, array $filters = []): array
    {
        return Violation::query()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'violations.vehicle_id', '=', 'vehicles.id')
            ->groupBy('vehicles.id', 'vehicles.registration_number', 'vehicles.brand', 'vehicles.model')
            ->selectRaw('
                vehicles.id,
                vehicles.registration_number,
                vehicles.brand,
                vehicles.model,
                COUNT(*) as violation_count,
                COALESCE(SUM(violations.fine_amount), 0) as total_fines
            ')
            ->orderByDesc('violation_count')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get unpaid violations.
     */
    public function getUnpaidViolations()
    {
        return Violation::with(['vehicle:id,registration_number,brand,model', 'driver:id,name'])
            ->unpaid()
            ->orderByDesc('violations.violation_date')
            ->get();
    }

    /**
     * Get violations by direction.
     */
    public function getByDirection(array $filters = []): array
    {
        return Violation::query()
            ->when(!empty($filters['from']) && !empty($filters['to']), fn($q) => $q->inPeriod($filters['from'], $filters['to']))
            ->join('vehicles', 'violations.vehicle_id', '=', 'vehicles.id')
            ->join('structures', 'vehicles.structure_ci', '=', 'structures.code')
            ->join('directions', 'structures.direction_id', '=', 'directions.id')
            ->groupBy('directions.id', 'directions.name', 'directions.code')
            ->selectRaw('
                directions.id,
                directions.name,
                directions.code,
                COUNT(*) as count,
                COALESCE(SUM(violations.fine_amount), 0) as total_fines
            ')
            ->orderByDesc('total_fines')
            ->get()
            ->toArray();
    }
}
