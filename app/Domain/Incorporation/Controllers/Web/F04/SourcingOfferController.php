<?php

namespace App\Domain\Incorporation\Controllers\Web\F04;

use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Models\SourcingOffer;
use App\Domain\Incorporation\Requests\F04\RetainOfferRequest;
use App\Domain\Incorporation\Requests\F04\StoreSourcingOfferRequest;
use App\Domain\Incorporation\Services\SourcingService;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Http\Controllers\Controller;
use RuntimeException;

class SourcingOfferController extends Controller
{
    public function __construct(protected SourcingService $service)
    {
    }

    public function create(Sourcing $sourcing)
    {
        // RG-F41-04 / RG-F41-09 : seuls les modeles actifs d'une grille validee sont proposables.
        $gridModels = GridModel::selectableForDownstream()->orderBy('code')->get();
        return view('f04.offers.create', compact('sourcing', 'gridModels'));
    }

    public function store(StoreSourcingOfferRequest $request, Sourcing $sourcing)
    {
        try {
            $data = $request->validated();
            $files = [
                'offer_path' => $request->file('offer_path'),
                'pro_forma_path' => $request->file('pro_forma_path'),
                'technical_sheet_path' => $request->file('technical_sheet_path'),
            ];
            $this->service->addOffer($sourcing, $data, array_filter($files));
        } catch (RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('f04.show', $sourcing)->with('success', 'Offre ajoutee.');
    }

    public function edit(Sourcing $sourcing, SourcingOffer $offer)
    {
        abort_unless($offer->sourcing_id === $sourcing->id, 404);
        // RG-F41-04 / RG-F41-09 : seuls les modeles actifs d'une grille validee sont proposables.
        $gridModels = GridModel::selectableForDownstream()->orderBy('code')->get();
        return view('f04.offers.edit', compact('sourcing', 'offer', 'gridModels'));
    }

    public function update(StoreSourcingOfferRequest $request, Sourcing $sourcing, SourcingOffer $offer)
    {
        abort_unless($offer->sourcing_id === $sourcing->id, 404);

        $data = $request->validated();
        $files = [
            'offer_path' => $request->file('offer_path'),
            'pro_forma_path' => $request->file('pro_forma_path'),
            'technical_sheet_path' => $request->file('technical_sheet_path'),
        ];
        $this->service->updateOffer($offer, $data, array_filter($files));

        return redirect()->route('f04.show', $sourcing)->with('success', 'Offre mise a jour.');
    }

    /**
     * CT-F04-01 : formulaire de retention qui demande un motif codifié
     * si le modèle de l'offre diffère du modèle budgété.
     */
    public function retainForm(Sourcing $sourcing, SourcingOffer $offer)
    {
        abort_unless($offer->sourcing_id === $sourcing->id, 404);
        $isModelChange = $offer->model_code !== $sourcing->budgeted_model_code;
        $motifs = SourcingService::CHANGE_MOTIF_CODES;
        return view('f04.offers.retain', compact('sourcing', 'offer', 'isModelChange', 'motifs'));
    }

    public function retain(RetainOfferRequest $request, Sourcing $sourcing, SourcingOffer $offer)
    {
        abort_unless($offer->sourcing_id === $sourcing->id, 404);
        try {
            $this->service->retainOffer($offer, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
        return redirect()->route('f04.show', $sourcing)->with('success', 'Offre retenue.');
    }

    public function destroy(Sourcing $sourcing, SourcingOffer $offer)
    {
        abort_unless($offer->sourcing_id === $sourcing->id, 404);
        try {
            $this->service->deleteOffer($offer);
        } catch (RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
        return redirect()->route('f04.show', $sourcing)->with('success', 'Offre supprimee.');
    }
}
