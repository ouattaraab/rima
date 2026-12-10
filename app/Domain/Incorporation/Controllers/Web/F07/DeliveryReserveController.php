<?php

namespace App\Domain\Incorporation\Controllers\Web\F07;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\DeliveryReserve;
use App\Domain\Incorporation\Requests\F07\LiftReserveRequest;
use App\Domain\Incorporation\Requests\F07\StoreReserveRequest;
use App\Domain\Incorporation\Services\DeliveryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F07 - Gestion des reserves de reception.
 */
class DeliveryReserveController extends Controller
{
    public function __construct(protected DeliveryService $service) {}

    public function create(Delivery $delivery): View
    {
        return view('f07.reserves.create', compact('delivery'));
    }

    public function store(StoreReserveRequest $request, Delivery $delivery): RedirectResponse
    {
        $this->service->addReserve($delivery, $request->validated());
        return redirect()->route('f07.show', $delivery)
            ->with('success', 'Reserve enregistree.');
    }

    public function edit(Delivery $delivery, DeliveryReserve $reserve): View
    {
        return view('f07.reserves.edit', compact('delivery', 'reserve'));
    }

    public function lift(LiftReserveRequest $request, Delivery $delivery, DeliveryReserve $reserve): RedirectResponse
    {
        $this->service->liftReserve($reserve, $request->validated());
        return redirect()->route('f07.show', $delivery)
            ->with('success', 'Reserve levee.');
    }
}
