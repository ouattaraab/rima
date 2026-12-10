<?php

namespace App\Domain\Incorporation\Controllers\Web\F07;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F07\NotifyAvailabilityRequest;
use App\Domain\Incorporation\Requests\F07\StoreDamageRequest;
use App\Domain\Incorporation\Requests\F07\StoreDeliveryRequest;
use App\Domain\Incorporation\Requests\F07\UpdateDeliveryRequest;
use App\Domain\Incorporation\Requests\F07\ValidateDeliveryRequest;
use App\Domain\Incorporation\Services\DeliveryService;
use App\Domain\Incorporation\Services\DocumentsChecklistService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DeliveryController extends Controller
{
    public function __construct(
        protected DeliveryService $service,
        protected DocumentsChecklistService $documents,
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $query = Delivery::with(['programLine', 'vehicle', 'reserves', 'damages'])
            ->orderByDesc('created_at');

        if ($status) {
            $query->where('status', $status);
        }

        $deliveries = $query->paginate(25);

        $eligible = ProgramLine::where('status', 'in_preparation')
            ->where(function ($q) {
                $q->whereDoesntHave('delivery')
                    ->orWhereHas('delivery', fn ($d) => $d->where('status', 'draft'));
            })
            ->orderBy('desired_delivery_date')
            ->get();

        return view('f07.index', compact('deliveries', 'eligible', 'status'));
    }

    /**
     * BPMN étape 1 — Concessionnaire → avis de disponibilité.
     */
    public function notifyAvailability(NotifyAvailabilityRequest $request): RedirectResponse
    {
        try {
            $programLine = ProgramLine::findOrFail($request->input('program_line_id'));
            $delivery = $this->service->notifyAvailability($programLine, $request->input('availability_notified_date'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['availability' => $e->getMessage()])->withInput();
        }
        return redirect()
            ->route('f07.show', $delivery)
            ->with('success', 'Avis de disponibilité enregistré et notifié à la DLA/DFC/DBCG.');
    }

    public function create(Request $request): View
    {
        $programLineId = $request->query('program_line_id');
        $programLine = $programLineId ? ProgramLine::findOrFail($programLineId) : null;

        $eligible = ProgramLine::where('status', 'in_preparation')
            ->where(function ($q) {
                $q->whereDoesntHave('delivery')
                    ->orWhereHas('delivery', fn ($d) => $d->where('status', 'draft'));
            })
            ->orderBy('desired_delivery_date')
            ->get();

        return view('f07.create', compact('programLine', 'eligible'));
    }

    public function store(StoreDeliveryRequest $request): RedirectResponse
    {
        try {
            $programLine = ProgramLine::findOrFail($request->input('program_line_id'));
            $delivery = $this->service->create($programLine, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('f07.show', $delivery)
            ->with('success', 'Fiche réception créée. Complétez les caractéristiques, documents et photos puis validez.');
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['programLine', 'reserves', 'damages', 'vehicle', 'receiver', 'validator']);

        $missingDocs = $this->documents->missing($delivery);
        $missingPhotos = $this->service->missingPhotoViews($delivery);
        $requiredPhotoViews = DeliveryService::REQUIRED_PHOTO_VIEWS;
        $requiredDocs = DocumentsChecklistService::REQUIRED_BY_NATURE[$delivery->programLine?->nature ?? 'Vehicule'] ?? [];

        return view('f07.show', compact('delivery', 'missingDocs', 'missingPhotos', 'requiredPhotoViews', 'requiredDocs'));
    }

    public function edit(Delivery $delivery): View
    {
        if ($delivery->status !== 'draft') {
            abort(403, 'Seules les fiches en brouillon sont modifiables.');
        }
        $delivery->load(['programLine']);
        return view('f07.edit', compact('delivery'));
    }

    public function update(UpdateDeliveryRequest $request, Delivery $delivery): RedirectResponse
    {
        try {
            $this->service->update($delivery, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()])->withInput();
        }

        return redirect()->route('f07.show', $delivery)
            ->with('success', 'Fiche réception mise à jour.');
    }

    public function validateForm(Delivery $delivery): View
    {
        if ($delivery->status === 'validated') {
            abort(409, 'Fiche déjà validée.');
        }
        $delivery->load(['programLine', 'reserves', 'damages']);
        $missingDocs = $this->documents->missing($delivery);
        $missingPhotos = $this->service->missingPhotoViews($delivery);
        return view('f07.validate', compact('delivery', 'missingDocs', 'missingPhotos'));
    }

    public function validateDelivery(ValidateDeliveryRequest $request, Delivery $delivery): RedirectResponse
    {
        try {
            $this->service->validateDelivery($delivery);
        } catch (RuntimeException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return redirect()->route('f07.show', $delivery)
            ->with('success', 'Réception validée. Véhicule créé dans le parc avec le statut « Disponible ».');
    }

    /**
     * CT-F07-05 : enregistre un dommage (photos obligatoires).
     */
    public function storeDamage(StoreDamageRequest $request, Delivery $delivery): RedirectResponse
    {
        try {
            $this->service->addDamage($delivery, $request->validated());
        } catch (RuntimeException $e) {
            return back()->withErrors(['damage' => $e->getMessage()])->withInput();
        }
        return redirect()->route('f07.show', $delivery)
            ->with('success', 'Dommage enregistré.');
    }
}
