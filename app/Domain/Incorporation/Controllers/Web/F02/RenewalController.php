<?php

namespace App\Domain\Incorporation\Controllers\Web\F02;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F02\EarlyRenewalRequest;
use App\Domain\Incorporation\Requests\F02\MatchRenewalRequest;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Incorporation\Services\RenewalMatchingService;
use App\Domain\Referential\Models\Structure;
use App\Domain\Vehicle\Models\Vehicle;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F02 - Identification des vehicules a renouveler et rapprochement avec le programme.
 */
class RenewalController extends Controller
{
    public function __construct(
        protected RenewalMatchingService $service,
        protected PrmResolver $prm,
    ) {
    }

    /**
     * Dashboard F02 : vehicules proches echeance + program_lines a rapprocher.
     */
    public function index(Request $request): View
    {
        $horizonMonths = (int) $request->integer('horizon', $this->prm->renewalAlertMonths());

        $vehiclesDue = $this->service
            ->vehiclesDueForRenewal($horizonMonths)
            ->with('primaryDriver')
            ->orderBy('theoretical_renewal_date')
            ->paginate(20, ['*'], 'vehicles_page')
            ->withQueryString();

        $linesAwaiting = $this->service
            ->programLinesAwaitingMatching()
            ->with('program')
            ->orderBy('desired_delivery_date')
            ->paginate(20, ['*'], 'lines_page')
            ->withQueryString();

        $structureLookup = Structure::where('is_active', true)
            ->get()
            ->keyBy('code')
            ->map(fn ($s) => $s->display_label)
            ->toArray();

        return view('f02.index', [
            'vehiclesDue' => $vehiclesDue,
            'linesAwaiting' => $linesAwaiting,
            'horizonMonths' => $horizonMonths,
            'structureLookup' => $structureLookup,
            // Note : la duree par defaut (PRM-02 DEFAULT) ; la vraie duree par vehicle est resolue
            // par PrmResolver::theoreticalUsageMonthsFor() dans UpdateRenewalDates.
            'theoreticalUsageMonths' => $this->prm->theoreticalUsageMonths(),
        ]);
    }

    /**
     * Lot 7 F02 : etat "Renouvellements avant echeance" -- liste les demandes
     * hors budget de type renouvellement_anticipe avec motif, decision et date.
     */
    public function earlyIndex(Request $request): View
    {
        $query = OutOfBudgetRequest::query()
            ->where('need_type', 'renouvellement_anticipe')
            ->with([
                'replacedVehicle:id,registration_number,chassis_number,brand,model,user_direction,commissioning_date,provision_date,contract_type,theoretical_renewal_date,code_immo_dbcg,code_immo_dfc,code_equipement',
                'dbcgDecider:id,first_name,last_name',
                'dcgflDecider:id,first_name,last_name',
                'creator:id,first_name,last_name',
            ])
            ->orderByDesc('submission_date')
            ->orderByDesc('created_at');

        if ($state = $request->get('state')) {
            $query->where('state', $state);
        }
        if ($direction = $request->get('direction')) {
            $query->where('requesting_direction', $direction);
        }

        $items = $query->paginate(25)->withQueryString();

        return view('f02.early-index', [
            'items' => $items,
            'state' => $state ?? null,
            'direction' => $direction ?? null,
        ]);
    }

    /**
     * Interface de rapprochement d'une program_line : affiche les suggestions.
     */
    public function matchForm(ProgramLine $line): View
    {
        abort_unless(in_array($line->status, ['draft', 'planned']), 400, 'Ligne non rapprochable (statut avance).');
        abort_if($line->replaced_vehicle_id !== null, 400, 'Cette ligne est deja rapprochee.');
        abort_if(
            $line->need_type !== 'renouvellement',
            400,
            "Seules les lignes de type 'renouvellement' sont rapprochables en F02 (ligne de type '{$line->need_type}')."
        );

        $suggestions = $this->service->suggestVehiclesFor($line, 20);

        return view('f02.match', [
            'line' => $line,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Applique le rapprochement.
     */
    public function match(MatchRenewalRequest $request, ProgramLine $line): RedirectResponse
    {
        abort_unless(in_array($line->status, ['draft', 'planned']), 400);
        abort_if($line->replaced_vehicle_id !== null, 400, 'Deja rapprochee.');
        abort_if(
            $line->need_type !== 'renouvellement',
            400,
            "Seules les lignes de type 'renouvellement' sont rapprochables en F02."
        );

        $vehicle = Vehicle::findOrFail($request->validated('vehicle_id'));

        try {
            $this->service->match($line, $vehicle, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['vehicle_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('f02.index')
            ->with('success', "Rapprochement effectue : {$line->equipment_code} <-> {$vehicle->registration_number}.");
    }

    /**
     * Annule un rapprochement.
     *
     * Lot 4 F02 : trace le user et la raison (si fournie en POST).
     */
    public function unmatch(Request $request, ProgramLine $line): RedirectResponse
    {
        abort_if($line->replaced_vehicle_id === null, 400, 'Ligne non rapprochee.');
        abort_unless(in_array($line->status, ['draft', 'planned']), 400);

        $reason = $request->input('reason');
        $this->service->unmatch($line, $request->user()?->id, $reason);

        return redirect()
            ->route('f02.index')
            ->with('success', 'Rapprochement annule.');
    }

    /**
     * Formulaire de renouvellement anticipe pour un vehicle donne.
     */
    public function earlyForm(Vehicle $vehicle): View
    {
        $isEarly = $this->isEarlyRenewal($vehicle);

        return view('f02.early', [
            'vehicle' => $vehicle,
            'isEarly' => $isEarly,
        ]);
    }

    /**
     * Cree une OutOfBudgetRequest avec need_type=renouvellement_anticipe.
     *
     * Lot 2 F02 (RG-F02-06) : la demande est soumise automatiquement a l'etat
     * 'submitted' et la validation DCGFL est inconditionnelle.
     * Lot 6 F02 : notification immediate aux DCGFL.
     */
    public function early(EarlyRenewalRequest $request, Vehicle $vehicle): RedirectResponse
    {
        try {
            $hb = $this->service->requestEarlyRenewal($vehicle, $request->validated(), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['motif' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('f02.early.index')
            ->with(
                'success',
                "Demande hors budget {$hb->request_number} soumise automatiquement. "
                . 'La validation DCGFL est requise (RG-F02-06) ; les DCGFL ont ete notifies.'
            );
    }

    protected function isEarlyRenewal(Vehicle $vehicle): bool
    {
        if (!$vehicle->theoretical_renewal_date) {
            return true; // sans date de reference, on considere qu'il s'agit d'une demande anticipee
        }
        return CarbonImmutable::parse($vehicle->theoretical_renewal_date)->isFuture();
    }
}
