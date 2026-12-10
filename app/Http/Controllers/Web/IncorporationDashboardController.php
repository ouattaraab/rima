<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\Registration;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Throwable;

/**
 * F16 - KPIs minimaux du flux d'incorporation (MVP1).
 * Vue d'ensemble a destination des roles cibles SODECI (DBCG / DFC / DGP / DCGFL).
 */
class IncorporationDashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('incorporation.dashboard', [
            'widgets' => $this->widgets(),
        ]);
    }

    /**
     * Retourne les KPIs incorporation. Chaque requete est isolee pour que
     * l'absence (temporaire) d'une table ne casse pas tout le tableau.
     *
     * @return array<string, int>
     */
    public function widgets(): array
    {
        return [
            'programmes_actifs'          => $this->safe(fn () => Program::where('status', 'published')->count()),
            'lignes_en_preparation'      => $this->safe(fn () => ProgramLine::where('status', 'in_preparation')->count()),
            'receptions_a_faire'         => $this->safe(fn () => ProgramLine::where('status', 'in_preparation')
                ->whereDoesntHave('delivery')->count()),
            'receptions_validees_mois'   => $this->safe(fn () => Delivery::where('status', 'validated')
                ->where('validated_at', '>=', now()->startOfMonth())->count()),
            'immatriculations_en_attente' => $this->safe(fn () => Vehicle::query()
                ->where('current_status', 'Disponible')
                ->whereNotExists(function ($q) {
                    $q->select(\DB::raw(1))
                        ->from('registrations')
                        ->whereColumn('registrations.vehicle_id', 'vehicles.id');
                })->count()),
            'commandes_en_cours'         => $this->safe(fn () => Order::whereIn('status', ['issued', 'partial_received'])->count()),
            'hors_budget_ouverts'        => $this->safe(fn () => OutOfBudgetRequest::query()
                ->whereNotIn('state', ['validated_dcgfl', 'cancelled'])->count()),
            'financements_alerte'        => $this->safe(fn () => Financing::where('mode', 'credit_bail')
                ->where('withdrawal_end_date', '<=', now()->addDays(30))->count()),
        ];
    }

    /**
     * Enveloppe anti-crash : retourne 0 si la requete echoue (table/colonne manquante).
     */
    protected function safe(\Closure $fn): int
    {
        try {
            return (int) $fn();
        } catch (Throwable $e) {
            report($e);
            return 0;
        }
    }
}
