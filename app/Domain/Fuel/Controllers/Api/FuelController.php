<?php

namespace App\Domain\Fuel\Controllers\Api;

use App\Domain\Fuel\Exports\FuelRecordsExport;
use App\Domain\Fuel\Imports\FuelRecordsImport;
use App\Domain\Fuel\Models\FuelImport;
use App\Domain\Fuel\Models\FuelRecord;
use App\Domain\Fuel\Models\FuelQuota;
use App\Domain\Fuel\Requests\ImportFuelRequest;
use App\Domain\Fuel\Requests\StoreFuelQuotaRequest;
use App\Domain\Fuel\Requests\StoreFuelRecordRequest;
use App\Domain\Fuel\Requests\UpdateFuelRecordRequest;
use App\Domain\Fuel\Services\FuelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class FuelController extends Controller
{
    public function __construct(protected FuelService $fuelService) {}

    public function index(Request $request): JsonResponse
    {
        $query = FuelRecord::with(['vehicle:id,registration_number,brand,model', 'fuelType:id,name', 'creator:id,name']);

        if ($search = $request->input('search')) {
            $query->whereHas('vehicle', fn($q) => $q->where('registration_number', 'like', "%{$search}%"));
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }
        if ($fuelTypeId = $request->input('fuel_type_id')) {
            $query->where('fuel_type_id', $fuelTypeId);
        }
        if ($vehicleId = $request->input('vehicle_id')) {
            $query->where('vehicle_id', $vehicleId);
        }
        if ($from = $request->input('from')) {
            $query->where('fill_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where('fill_date', '<=', $to);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $records = $query->orderByDesc('fill_date')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $records->items(),
            'pagination' => [
                'total' => $records->total(),
                'per_page' => $records->perPage(),
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
            ],
        ]);
    }

    public function store(StoreFuelRecordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';

        if ($request->hasFile('receipt_photo')) {
            $data['receipt_photo'] = $request->file('receipt_photo')->store('fuel/receipts', 'public');
        }

        $record = FuelRecord::create($data);

        return response()->json(['success' => true, 'data' => $record->load(['vehicle', 'fuelType'])], 201);
    }

    public function show(string $id): JsonResponse
    {
        $record = FuelRecord::with(['vehicle', 'fuelType', 'creator', 'validator', 'driver'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $record]);
    }

    public function update(UpdateFuelRecordRequest $request, string $id): JsonResponse
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isEditable()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Non modifiable.']], 403);
        }

        $data = $request->validated();

        if ($record->isRejected()) {
            $data['status'] = 'draft';
            $data['rejection_reason'] = null;
            $data['rejection_comment'] = null;
        }

        if ($request->hasFile('receipt_photo')) {
            $data['receipt_photo'] = $request->file('receipt_photo')->store('fuel/receipts', 'public');
        }

        $record->update($data);

        return response()->json(['success' => true, 'data' => $record->fresh()->load(['vehicle', 'fuelType'])]);
    }

    public function destroy(string $id): JsonResponse
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les brouillons peuvent être supprimés.']], 403);
        }

        $record->delete();

        return response()->json(['success' => true, 'message' => 'Supprimé.']);
    }

    public function validateRecord(string $id): JsonResponse
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les brouillons peuvent être validés.']], 403);
        }

        $record->update([
            'status' => 'validated',
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $record->fresh()]);
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:255',
            'rejection_comment' => 'nullable|string|max:1000',
        ]);

        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les brouillons peuvent être rejetés.']], 403);
        }

        $record->update([
            'status' => 'rejected',
            'rejection_reason' => $request->input('rejection_reason'),
            'rejection_comment' => $request->input('rejection_comment'),
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $record->fresh()]);
    }

    public function import(ImportFuelRequest $request): JsonResponse
    {
        $file = $request->file('file');

        $import = FuelImport::create([
            'filename' => $file->getClientOriginalName(),
            'source' => $request->input('source'),
            'imported_by' => auth()->id(),
        ]);

        $importer = new FuelRecordsImport(auth()->id(), $import->id, $request->input('source'));
        Excel::import($importer, $file);

        $import->update([
            'records_count' => $importer->imported + $importer->skipped,
            'success_count' => $importer->imported,
            'error_count' => $importer->skipped,
            'errors_detail' => !empty($importer->errors) ? $importer->errors : null,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'imported' => $importer->imported,
                'skipped' => $importer->skipped,
                'errors' => $importer->errors,
            ],
        ]);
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
                'overview' => $this->fuelService->getStats($filters),
                'by_fuel_type' => $this->fuelService->getByFuelType($filters),
                'by_source' => $this->fuelService->getBySource($filters),
                'top_vehicles' => $this->fuelService->getTopVehicles(10, $filters),
                'cost_trends' => $this->fuelService->getCostTrends($filters),
                'by_direction' => $this->fuelService->getByDirection($filters),
            ],
        ]);
    }

    public function export(Request $request)
    {
        $filters = $request->only(['status', 'source', 'vehicle_id', 'from', 'to', 'fuel_type_id']);
        return Excel::download(new FuelRecordsExport($filters), 'carburant_' . now()->format('Y-m-d') . '.xlsx');
    }

    // ── Quotas ──────────────────────────────────────────────
    public function quotas(Request $request): JsonResponse
    {
        $quotas = FuelQuota::with('creator')->orderByDesc('period_start')->paginate(20);

        return response()->json(['success' => true, 'data' => $quotas->items(), 'pagination' => [
            'total' => $quotas->total(),
            'current_page' => $quotas->currentPage(),
            'last_page' => $quotas->lastPage(),
        ]]);
    }

    public function storeQuota(StoreFuelQuotaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $typeMap = [
            'vehicle' => \App\Domain\Vehicle\Models\Vehicle::class,
            'direction' => \App\Domain\Referential\Models\Direction::class,
            'structure' => \App\Domain\Referential\Models\Structure::class,
        ];
        $data['quotable_type'] = $typeMap[$data['quotable_type']] ?? $data['quotable_type'];
        $data['created_by'] = auth()->id();

        $quota = FuelQuota::create($data);

        return response()->json(['success' => true, 'data' => $quota], 201);
    }

    public function updateQuota(Request $request, string $id): JsonResponse
    {
        $quota = FuelQuota::findOrFail($id);
        $validated = $request->validate([
            'quota_liters' => 'required|numeric|min:1',
            'quota_amount' => 'nullable|numeric|min:0',
        ]);
        $quota->update($validated);

        return response()->json(['success' => true, 'data' => $quota->fresh()]);
    }

    public function deleteQuota(string $id): JsonResponse
    {
        FuelQuota::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Quota supprimé.']);
    }
}
