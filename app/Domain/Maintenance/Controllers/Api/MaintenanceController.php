<?php

namespace App\Domain\Maintenance\Controllers\Api;

use App\Domain\Maintenance\Exports\MaintenanceOrdersExport;
use App\Domain\Maintenance\Models\Garage;
use App\Domain\Maintenance\Models\MaintenanceOrder;
use App\Domain\Maintenance\Requests\StoreGarageRequest;
use App\Domain\Maintenance\Requests\StoreMaintenanceOrderRequest;
use App\Domain\Maintenance\Requests\UpdateMaintenanceOrderRequest;
use App\Domain\Maintenance\Services\MaintenanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class MaintenanceController extends Controller
{
    public function __construct(protected MaintenanceService $maintenanceService) {}

    public function index(Request $request): JsonResponse
    {
        $query = MaintenanceOrder::with([
            'vehicle:id,registration_number,brand,model',
            'garage:id,name,type',
            'creator:id,name',
            'assignee:id,name',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn($v) => $v->where('registration_number', 'like', "%{$search}%"));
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
        if ($vehicleId = $request->input('vehicle_id')) {
            $query->where('vehicle_id', $vehicleId);
        }
        if ($from = $request->input('from')) {
            $query->where('entry_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where('entry_date', '<=', $to);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $orders = $query->orderByDesc('entry_date')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    public function store(StoreMaintenanceOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['reported_by'] = auth()->id();
        $data['status'] = 'draft';

        $order = MaintenanceOrder::create($data);

        return response()->json([
            'success' => true,
            'data' => $order->load(['vehicle', 'garage']),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $order = MaintenanceOrder::with([
            'vehicle', 'garage', 'parts', 'creator', 'reporter',
            'assignee', 'validator', 'completedBy',
        ])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $order]);
    }

    public function update(UpdateMaintenanceOrderRequest $request, string $id): JsonResponse
    {
        $order = MaintenanceOrder::findOrFail($id);

        if (!$order->isEditable()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Non modifiable.']], 403);
        }

        $order->update($request->validated());

        return response()->json(['success' => true, 'data' => $order->fresh()->load(['vehicle', 'garage'])]);
    }

    public function destroy(string $id): JsonResponse
    {
        $order = MaintenanceOrder::findOrFail($id);

        if (!$order->isDraft()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les brouillons peuvent etre supprimes.']], 403);
        }

        $order->delete();

        return response()->json(['success' => true, 'message' => 'Supprime.']);
    }

    public function startWork(string $id): JsonResponse
    {
        $order = MaintenanceOrder::findOrFail($id);

        if (!in_array($order->status, ['draft', 'pending'])) {
            return response()->json(['success' => false, 'error' => ['message' => 'Cet ordre ne peut pas etre demarre.']], 403);
        }

        $order->update(['status' => 'in_progress']);

        if ($order->vehicle) {
            $order->vehicle->update(['status' => 'En reparation']);
        }

        return response()->json(['success' => true, 'data' => $order->fresh()]);
    }

    public function completeOrder(string $id): JsonResponse
    {
        $order = MaintenanceOrder::findOrFail($id);

        if ($order->status !== 'in_progress') {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les ordres en cours peuvent etre termines.']], 403);
        }

        $order->update([
            'status' => 'completed',
            'completed_by' => auth()->id(),
            'completed_at' => now(),
            'actual_completion' => now()->toDateString(),
        ]);

        if ($order->vehicle) {
            $order->vehicle->update(['status' => 'En service']);
        }

        return response()->json(['success' => true, 'data' => $order->fresh()]);
    }

    public function cancelOrder(string $id): JsonResponse
    {
        $order = MaintenanceOrder::findOrFail($id);

        if (in_array($order->status, ['completed', 'cancelled'])) {
            return response()->json(['success' => false, 'error' => ['message' => 'Cet ordre ne peut pas etre annule.']], 403);
        }

        $order->update(['status' => 'cancelled']);

        return response()->json(['success' => true, 'data' => $order->fresh()]);
    }

    public function export(Request $request)
    {
        $filters = $request->only(['status', 'type', 'category', 'priority', 'garage_id', 'vehicle_id', 'from', 'to']);
        return Excel::download(new MaintenanceOrdersExport($filters), 'maintenance_' . now()->format('Y-m-d') . '.xlsx');
    }

    public function stats(Request $request): JsonResponse
    {
        $filters = [
            'from' => $request->input('from', now()->startOfYear()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'direction_id' => $request->input('direction_id'),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'overview' => $this->maintenanceService->getStats($filters),
                'by_type' => $this->maintenanceService->getByType($filters),
                'by_category' => $this->maintenanceService->getByCategory($filters),
                'top_vehicles' => $this->maintenanceService->getTopVehicles(10, $filters),
                'cost_trends' => $this->maintenanceService->getCostTrends($filters),
                'by_direction' => $this->maintenanceService->getByDirection($filters),
                'by_garage' => $this->maintenanceService->getByGarage($filters),
                'immobilization' => $this->maintenanceService->getImmobilizationStats($filters),
                'overdue_orders' => $this->maintenanceService->getOverdueOrders(),
            ],
        ]);
    }

    // -- Garages ---------------------------------------------------------
    public function garages(Request $request): JsonResponse
    {
        $garages = Garage::withCount('maintenanceOrders')->orderBy('name')->get();

        return response()->json(['success' => true, 'data' => $garages]);
    }

    public function storeGarage(StoreGarageRequest $request): JsonResponse
    {
        $data = $request->validated();
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        $garage = Garage::create($data);

        return response()->json(['success' => true, 'data' => $garage], 201);
    }

    public function updateGarage(Request $request, string $id): JsonResponse
    {
        $garage = Garage::findOrFail($id);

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

        return response()->json(['success' => true, 'data' => $garage->fresh()]);
    }
}
