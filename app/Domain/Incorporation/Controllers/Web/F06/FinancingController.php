<?php

namespace App\Domain\Incorporation\Controllers\Web\F06;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Requests\F06\StoreFinancingRequest;
use App\Domain\Incorporation\Services\FinancingService;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Referential\Models\Bank;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancingController extends Controller
{
    public function __construct(
        protected FinancingService $service,
        protected PrmResolver $prm,
    ) {
    }

    public function index(Request $request): View
    {
        $mode = $request->query('mode');
        $status = $request->query('status');
        $financings = Financing::query()
            ->with(['order:id,order_number,status,total_amount_ttc,dealer_id', 'bank:id,name'])
            ->when($mode, fn ($q) => $q->where('mode', $mode))
            ->when($status, fn ($q) => $q->where('approval_status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('f06.index', [
            'financings' => $financings,
            'mode' => $mode,
            'status' => $status,
            'alertDays' => $this->prm->financingEndAlertDays(),
        ]);
    }

    public function show(Financing $financing): View
    {
        $financing->load(['order.lines.programLine', 'bank', 'creator']);
        return view('f06.show', [
            'financing' => $financing,
            'theoreticalEndDate' => $this->service->theoreticalEndDate($financing),
            'isReadyForClosure' => $this->service->isReadyForClosure($financing),
            'alertDays' => $this->prm->financingEndAlertDays(),
        ]);
    }

    public function create(Request $request): View
    {
        $request->validate(['order_id' => 'required|uuid|exists:orders,id']);
        $order = Order::with('lines.programLine', 'financing')->findOrFail($request->query('order_id'));

        $defaultMode = $this->service->defaultModeForOrder($order);
        $banks = Bank::where('is_active', true)->orderBy('name')->get();

        return view('f06.create', [
            'order' => $order,
            'defaultMode' => $defaultMode,
            'banks' => $banks,
            'creditBailDuration' => $this->prm->creditBailStandardMonths(),
        ]);
    }

    public function store(StoreFinancingRequest $request): RedirectResponse
    {
        $order = Order::findOrFail($request->validated('order_id'));
        try {
            $financing = $this->service->create($order, $request->validated());
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $route = $financing->mode === 'funds_own' ? 'f06.funds-own.edit' : 'f06.credit-bail.edit';
        return redirect()->route($route, $financing)
            ->with('success', 'Financement créé. Attente d\'approbation par le Validateur DFC.');
    }

    /**
     * BPMN : Validateur DFC approuve le mode de financement.
     */
    public function approve(Financing $financing): RedirectResponse
    {
        try {
            $this->service->approve($financing);
            return back()->with('success', 'Mode de financement approuvé.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * BPMN : Validateur DFC rejette le mode de financement.
     */
    public function reject(Request $request, Financing $financing): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:2000']]);
        try {
            $this->service->reject($financing, $data['rejection_reason']);
            return back()->with('success', 'Mode de financement rejeté. Le dossier est bloqué.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * BPMN étape 3 (fonds propres) : DLA transmet le dossier à DL/Achats.
     */
    public function transmitDossier(Financing $financing): RedirectResponse
    {
        try {
            $this->service->transmitFundsOwnDossier($financing);
            return back()->with('success', 'Dossier fonds propres transmis à DL/Achats.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
