<?php

namespace App\Domain\Maintenance\Controllers\Web;

use App\Domain\Maintenance\Exports\MaintenanceOrdersExport;
use App\Domain\Maintenance\Models\Garage;
use App\Domain\Maintenance\Models\MaintenanceOrder;
use App\Domain\Maintenance\Requests\StoreGarageRequest;
use App\Domain\Maintenance\Requests\StoreMaintenanceOrderRequest;
use App\Domain\Maintenance\Requests\UpdateMaintenanceOrderRequest;
use App\Domain\Maintenance\Services\MaintenanceService;
use App\Domain\Referential\Models\Direction;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class MaintenanceController extends Controller
{
    public function __construct(protected MaintenanceService $maintenanceService) {}

    // -- Liste -----------------------------------------------------------
    public function index(Request $request)
    {
        $query = MaintenanceOrder::with(['vehicle', 'garage', 'creator', 'assignee']);

        // Filtres
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn($v) => $v->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('maintenance_orders.status', $status);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($garageId = $request->input('garage_id')) {
            $query->where('garage_id', $garageId);
        }

        if ($from = $request->input('from')) {
            $query->where('entry_date', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->where('entry_date', '<=', $to);
        }

        $orders = $query->orderByDesc('entry_date')->paginate(20)->withQueryString();
        $garages = Garage::active()->orderBy('name')->get();

        // Stats rapides pour les cards en haut
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        // Durée moyenne d'immobilisation (jours) pour les ordres complétés
        $avgDuration = MaintenanceOrder::completed()
            ->whereNotNull('actual_completion')
            ->selectRaw('AVG(DATEDIFF(actual_completion, entry_date)) as avg_days')
            ->value('avg_days');

        $quickStats = [
            'total_month' => MaintenanceOrder::whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])->inPeriod($monthStart, $monthEnd)->count(),
            'cost_month' => MaintenanceOrder::whereNotIn('maintenance_orders.status', ['draft', 'cancelled'])->inPeriod($monthStart, $monthEnd)->sum('actual_cost'),
            'in_progress' => MaintenanceOrder::inProgress()->count(),
            'pending' => MaintenanceOrder::pending()->count(),
            'avg_duration' => $avgDuration ? round($avgDuration, 1) : 0,
        ];

        return view('maintenance.index', compact('orders', 'garages', 'quickStats'));
    }

    // -- Creation --------------------------------------------------------
    public function create()
    {
        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $garages = Garage::active()->orderBy('name')->get();

        return view('maintenance.create', compact('vehicles', 'garages'));
    }

    public function store(StoreMaintenanceOrderRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['reported_by'] = auth()->id();
        $data['status'] = 'draft';

        MaintenanceOrder::create($data);

        return redirect()->route('maintenance.index')->with('success', 'Ordre de maintenance cree avec succes.');
    }

    // -- Detail ----------------------------------------------------------
    public function show(string $order)
    {
        $order = MaintenanceOrder::with([
            'vehicle', 'garage', 'parts', 'creator', 'reporter',
            'assignee', 'validator', 'completedBy',
        ])->findOrFail($order);

        // Historique du vehicule (derniers 10 ordres)
        $vehicleHistory = MaintenanceOrder::where('vehicle_id', $order->vehicle_id)
            ->where('id', '!=', $order->id)
            ->with('garage')
            ->orderByDesc('entry_date')
            ->limit(10)
            ->get();

        return view('maintenance.show', compact('order', 'vehicleHistory'));
    }

    // -- Edition ---------------------------------------------------------
    public function edit(string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if (!$order->isEditable()) {
            return redirect()->route('maintenance.show', $order->id)->with('error', 'Cet ordre ne peut plus etre modifie.');
        }

        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $garages = Garage::active()->orderBy('name')->get();

        return view('maintenance.edit', compact('order', 'vehicles', 'garages'));
    }

    public function update(UpdateMaintenanceOrderRequest $request, string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if (!$order->isEditable()) {
            return redirect()->route('maintenance.show', $order->id)->with('error', 'Cet ordre ne peut plus etre modifie.');
        }

        $order->update($request->validated());

        return redirect()->route('maintenance.show', $order->id)->with('success', 'Ordre de maintenance mis a jour.');
    }

    // -- Suppression -----------------------------------------------------
    public function destroy(string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if (!$order->isDraft()) {
            return redirect()->route('maintenance.index')->with('error', 'Seuls les brouillons peuvent etre supprimes.');
        }

        $order->delete();

        return redirect()->route('maintenance.index')->with('success', 'Ordre de maintenance supprime.');
    }

    // -- Demarrer les travaux -------------------------------------------
    public function startWork(string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if (!in_array($order->status, ['draft', 'pending'])) {
            return redirect()->route('maintenance.show', $order->id)->with('error', 'Cet ordre ne peut pas etre demarre.');
        }

        $order->update(['status' => 'in_progress']);

        // Mettre le vehicule en reparation
        if ($order->vehicle) {
            $order->vehicle->update(['status' => 'En reparation']);
        }

        return redirect()->route('maintenance.show', $order->id)->with('success', 'Travaux demarres.');
    }

    // -- Terminer l'ordre -----------------------------------------------
    public function completeOrder(string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if ($order->status !== 'in_progress') {
            return redirect()->route('maintenance.show', $order->id)->with('error', 'Seuls les ordres en cours peuvent etre termines.');
        }

        $order->update([
            'status' => 'completed',
            'completed_by' => auth()->id(),
            'completed_at' => now(),
            'actual_completion' => now()->toDateString(),
        ]);

        // Remettre le vehicule en service
        if ($order->vehicle) {
            $order->vehicle->update(['status' => 'En service']);
        }

        return redirect()->route('maintenance.show', $order->id)->with('success', 'Ordre de maintenance termine.');
    }

    // -- Annuler l'ordre ------------------------------------------------
    public function cancelOrder(string $order)
    {
        $order = MaintenanceOrder::findOrFail($order);

        if (in_array($order->status, ['completed', 'cancelled'])) {
            return redirect()->route('maintenance.show', $order->id)->with('error', 'Cet ordre ne peut pas etre annule.');
        }

        $order->update(['status' => 'cancelled']);

        return redirect()->route('maintenance.show', $order->id)->with('success', 'Ordre de maintenance annule.');
    }

    // -- Export Excel ----------------------------------------------------
    public function export(Request $request)
    {
        $filters = $request->only(['status', 'type', 'category', 'priority', 'garage_id', 'vehicle_id', 'from', 'to']);
        $filename = 'maintenance_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new MaintenanceOrdersExport($filters), $filename);
    }

    // -- Statistiques ----------------------------------------------------
    public function stats(Request $request)
    {
        $filters = [
            'from' => $request->input('from', now()->startOfYear()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'direction_id' => $request->input('direction_id'),
        ];

        $stats = $this->maintenanceService->getStats($filters);
        $byType = $this->maintenanceService->getByType($filters);
        $byCategory = $this->maintenanceService->getByCategory($filters);
        $topVehicles = $this->maintenanceService->getTopVehicles(10, $filters);
        $costTrends = $this->maintenanceService->getCostTrends($filters);
        $byDirection = $this->maintenanceService->getByDirection($filters);
        $byGarage = $this->maintenanceService->getByGarage($filters);
        $immobilization = $this->maintenanceService->getImmobilizationStats($filters);
        $overdueOrders = $this->maintenanceService->getOverdueOrders();
        $directions = Direction::where('is_active', true)->orderBy('name')->get();

        return view('maintenance.stats', compact(
            'stats', 'byType', 'byCategory', 'topVehicles',
            'costTrends', 'byDirection', 'byGarage', 'immobilization',
            'overdueOrders', 'directions', 'filters'
        ));
    }

    // -- Garages ---------------------------------------------------------
    public function garages(Request $request)
    {
        $garages = Garage::withCount('maintenanceOrders')
            ->orderBy('name')
            ->get();

        return view('maintenance.garages', compact('garages'));
    }

    public function storeGarage(StoreGarageRequest $request)
    {
        $data = $request->validated();
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        Garage::create($data);

        return redirect()->route('maintenance.garages')->with('success', 'Garage cree avec succes.');
    }

    public function updateGarage(Request $request, string $garage)
    {
        $garage = Garage::findOrFail($garage);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:interne,externe',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'specialties' => 'nullable|array',
            'specialties.*' => 'string|in:mecanique,carrosserie,electrique,pneus,climatisation,diagnostic',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $garage->update($validated);

        return redirect()->route('maintenance.garages')->with('success', 'Garage mis a jour.');
    }
}
