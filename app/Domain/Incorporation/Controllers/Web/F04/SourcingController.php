<?php

namespace App\Domain\Incorporation\Controllers\Web\F04;

use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Requests\F04\StoreSourcingRequest;
use App\Domain\Incorporation\Requests\F04\UpdateSourcingRequest;
use App\Domain\Incorporation\Requests\F04\ValidateSourcingRequest;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Incorporation\Services\SourcingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use RuntimeException;

class SourcingController extends Controller
{
    public function __construct(
        protected SourcingService $service,
        protected PrmResolver $prm,
    ) {
    }

    public function index(Request $request)
    {
        $status = $request->input('status');
        $query = Sourcing::with('programLine', 'retainedOffer')->latest();
        if ($status) {
            $query->where('status', $status);
        }

        $sourcings = $query->paginate(25)->withQueryString();

        $eligibleLines = ProgramLine::where('status', 'planned')
            ->whereDoesntHave('sourcing')
            ->orderBy('desired_delivery_date')
            ->get();

        return view('f04.index', compact('sourcings', 'eligibleLines'));
    }

    public function create(Request $request)
    {
        $lineId = $request->input('program_line_id');
        $line = $lineId ? ProgramLine::findOrFail($lineId) : null;

        $eligibleLines = ProgramLine::where('status', 'planned')
            ->whereDoesntHave('sourcing')
            ->orderBy('desired_delivery_date')
            ->get();

        return view('f04.create', compact('line', 'eligibleLines'));
    }

    public function store(StoreSourcingRequest $request)
    {
        $line = ProgramLine::findOrFail($request->input('program_line_id'));

        try {
            $sourcing = $this->service->create($line, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('f04.show', $sourcing)
            ->with('success', "Sourcing demarre pour la ligne {$line->equipment_code}.");
    }

    public function show(Sourcing $sourcing)
    {
        $sourcing->load('programLine', 'offers.creator', 'validator', 'creator');
        $minOffers = $this->prm->minComparativeOffers();
        $varianceThreshold = $this->prm->priceVarianceThresholdPercent();

        return view('f04.show', compact('sourcing', 'minOffers', 'varianceThreshold'));
    }

    public function edit(Sourcing $sourcing)
    {
        return view('f04.edit', compact('sourcing'));
    }

    public function update(UpdateSourcingRequest $request, Sourcing $sourcing)
    {
        if ($sourcing->status !== 'draft') {
            return back()->withErrors(['error' => 'Sourcing deja valide, modification interdite.']);
        }
        $sourcing->update($request->validated());

        return redirect()->route('f04.show', $sourcing)->with('success', 'Sourcing mis a jour.');
    }

    public function validateForm(Sourcing $sourcing)
    {
        $sourcing->load('programLine', 'offers');
        $minOffers = $this->prm->minComparativeOffers();
        $varianceThreshold = $this->prm->priceVarianceThresholdPercent();
        $sessionCandidates = $this->service->sessionCandidates();

        return view('f04.validate', compact(
            'sourcing',
            'minOffers',
            'varianceThreshold',
            'sessionCandidates',
        ));
    }

    public function validateSourcing(ValidateSourcingRequest $request, Sourcing $sourcing)
    {
        try {
            $this->service->validateSourcing($sourcing, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('f04.show', $sourcing)
            ->with('success', "Sourcing validé par la séance DLA-DCGFL-DBCG. La ligne {$sourcing->programLine->equipment_code} est prête pour lettre de commande (RG-F04-06).");
    }
}
