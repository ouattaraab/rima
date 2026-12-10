<?php

namespace App\Domain\Fuel\Controllers\Web;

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
use App\Domain\Referential\Models\Direction;
use App\Domain\Referential\Models\FuelType;
use App\Domain\Referential\Models\Structure;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class FuelController extends Controller
{
    public function __construct(protected FuelService $fuelService) {}

    // ── Liste ───────────────────────────────────────────────
    public function index(Request $request)
    {
        $query = FuelRecord::with(['vehicle', 'fuelType', 'creator']);

        // Filtres
        if ($search = $request->input('search')) {
            $query->whereHas('vehicle', fn($q) => $q->where('registration_number', 'like', "%{$search}%")
                ->orWhere('brand', 'like', "%{$search}%")
                ->orWhere('model', 'like', "%{$search}%"));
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

        if ($from = $request->input('from')) {
            $query->where('fill_date', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->where('fill_date', '<=', $to);
        }

        $records = $query->orderByDesc('fill_date')->paginate(20)->withQueryString();
        $fuelTypes = FuelType::where('is_active', true)->orderBy('name')->get();

        // Stats rapides pour les cards en haut
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $quickStats = [
            'total_month' => FuelRecord::validated()->inPeriod($monthStart, $monthEnd)->count(),
            'liters_month' => FuelRecord::validated()->inPeriod($monthStart, $monthEnd)->sum('quantity_liters'),
            'cost_month' => FuelRecord::validated()->inPeriod($monthStart, $monthEnd)->sum('total_cost'),
            'pending' => FuelRecord::draft()->count(),
        ];

        return view('fuel.index', compact('records', 'fuelTypes', 'quickStats'));
    }

    // ── Création ────────────────────────────────────────────
    public function create()
    {
        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $fuelTypes = FuelType::where('is_active', true)->orderBy('name')->get();

        return view('fuel.create', compact('vehicles', 'fuelTypes'));
    }

    public function store(StoreFuelRecordRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';

        // Upload photo reçu
        if ($request->hasFile('receipt_photo')) {
            $data['receipt_photo'] = $request->file('receipt_photo')->store('fuel/receipts', 'public');
        }

        FuelRecord::create($data);

        return redirect()->route('fuel.index')->with('success', 'Enregistrement carburant créé avec succès.');
    }

    // ── Détail ──────────────────────────────────────────────
    public function show(string $id)
    {
        $record = FuelRecord::with(['vehicle', 'fuelType', 'creator', 'validator', 'driver'])->findOrFail($id);

        // Historique du véhicule (derniers 10 pleins)
        $vehicleHistory = FuelRecord::where('vehicle_id', $record->vehicle_id)
            ->where('id', '!=', $record->id)
            ->with('fuelType')
            ->orderByDesc('fill_date')
            ->limit(10)
            ->get();

        return view('fuel.show', compact('record', 'vehicleHistory'));
    }

    // ── Édition ─────────────────────────────────────────────
    public function edit(string $id)
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isEditable()) {
            return redirect()->route('fuel.show', $id)->with('error', 'Cet enregistrement ne peut plus être modifié.');
        }

        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $fuelTypes = FuelType::where('is_active', true)->orderBy('name')->get();

        return view('fuel.edit', compact('record', 'vehicles', 'fuelTypes'));
    }

    public function update(UpdateFuelRecordRequest $request, string $id)
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isEditable()) {
            return redirect()->route('fuel.show', $id)->with('error', 'Cet enregistrement ne peut plus être modifié.');
        }

        $data = $request->validated();

        // Reset status to draft if it was rejected
        if ($record->isRejected()) {
            $data['status'] = 'draft';
            $data['rejection_reason'] = null;
            $data['rejection_comment'] = null;
        }

        if ($request->hasFile('receipt_photo')) {
            $data['receipt_photo'] = $request->file('receipt_photo')->store('fuel/receipts', 'public');
        }

        $record->update($data);

        return redirect()->route('fuel.show', $id)->with('success', 'Enregistrement mis à jour.');
    }

    // ── Suppression ─────────────────────────────────────────
    public function destroy(string $id)
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return redirect()->route('fuel.index')->with('error', 'Seuls les brouillons peuvent être supprimés.');
        }

        $record->delete();

        return redirect()->route('fuel.index')->with('success', 'Enregistrement supprimé.');
    }

    // ── Validation / Rejet ──────────────────────────────────
    public function validateRecord(Request $request, string $id)
    {
        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return redirect()->route('fuel.show', $id)->with('error', 'Seuls les brouillons peuvent être validés.');
        }

        $record->update([
            'status' => 'validated',
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return redirect()->route('fuel.show', $id)->with('success', 'Enregistrement validé.');
    }

    public function reject(Request $request, string $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:255',
            'rejection_comment' => 'nullable|string|max:1000',
        ]);

        $record = FuelRecord::findOrFail($id);

        if (!$record->isDraft()) {
            return redirect()->route('fuel.show', $id)->with('error', 'Seuls les brouillons peuvent être rejetés.');
        }

        $record->update([
            'status' => 'rejected',
            'rejection_reason' => $request->input('rejection_reason'),
            'rejection_comment' => $request->input('rejection_comment'),
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return redirect()->route('fuel.show', $id)->with('success', 'Enregistrement rejeté.');
    }

    // ── Import Excel ────────────────────────────────────────
    public function importForm()
    {
        $recentImports = FuelImport::with('importer')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('fuel.import', compact('recentImports'));
    }

    public function processImport(ImportFuelRequest $request)
    {
        $file = $request->file('file');

        // Créer l'enregistrement d'import
        $import = FuelImport::create([
            'filename' => $file->getClientOriginalName(),
            'source' => $request->input('source'),
            'imported_by' => auth()->id(),
        ]);

        // Lancer l'import
        $importer = new FuelRecordsImport(auth()->id(), $import->id, $request->input('source'));
        Excel::import($importer, $file);

        // Mettre à jour les stats d'import
        $import->update([
            'records_count' => $importer->imported + $importer->skipped,
            'success_count' => $importer->imported,
            'error_count' => $importer->skipped,
            'errors_detail' => !empty($importer->errors) ? $importer->errors : null,
        ]);

        $message = "{$importer->imported} enregistrement(s) importé(s) avec succès.";
        if ($importer->skipped > 0) {
            $message .= " {$importer->skipped} ligne(s) ignorée(s).";
        }

        return redirect()->route('fuel.import')->with('success', $message)
            ->with('import_result', [
                'imported' => $importer->imported,
                'skipped' => $importer->skipped,
                'errors' => $importer->errors,
            ]);
    }

    // ── Export Excel ────────────────────────────────────────
    public function export(Request $request)
    {
        $filters = $request->only(['status', 'source', 'vehicle_id', 'from', 'to', 'fuel_type_id']);
        $filename = 'carburant_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new FuelRecordsExport($filters), $filename);
    }

    // ── Statistiques ────────────────────────────────────────
    public function stats(Request $request)
    {
        $filters = [
            'from' => $request->input('from', now()->startOfYear()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'direction_id' => $request->input('direction_id'),
        ];

        $stats = $this->fuelService->getStats($filters);
        $byFuelType = $this->fuelService->getByFuelType($filters);
        $bySource = $this->fuelService->getBySource($filters);
        $topVehicles = $this->fuelService->getTopVehicles(10, $filters);
        $costTrends = $this->fuelService->getCostTrends($filters);
        $byDirection = $this->fuelService->getByDirection($filters);
        $directions = Direction::where('is_active', true)->orderBy('name')->get();

        return view('fuel.stats', compact(
            'stats', 'byFuelType', 'bySource', 'topVehicles',
            'costTrends', 'byDirection', 'directions', 'filters'
        ));
    }

    // ── Quotas ──────────────────────────────────────────────
    public function quotas(Request $request)
    {
        $quotas = FuelQuota::with('creator')
            ->orderByDesc('period_start')
            ->paginate(20);

        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model')
            ->get();
        $directions = Direction::where('is_active', true)->orderBy('name')->get();
        $structures = Structure::where('is_active', true)->orderBy('name')->get();

        return view('fuel.quotas', compact('quotas', 'vehicles', 'directions', 'structures'));
    }

    public function storeQuota(StoreFuelQuotaRequest $request)
    {
        $data = $request->validated();

        // Normaliser le quotable_type en nom de classe
        $typeMap = [
            'vehicle' => Vehicle::class,
            'direction' => Direction::class,
            'structure' => Structure::class,
        ];
        $data['quotable_type'] = $typeMap[$data['quotable_type']] ?? $data['quotable_type'];
        $data['created_by'] = auth()->id();

        FuelQuota::create($data);

        return redirect()->route('fuel.quotas')->with('success', 'Quota créé avec succès.');
    }

    public function updateQuota(Request $request, string $id)
    {
        $quota = FuelQuota::findOrFail($id);

        $validated = $request->validate([
            'quota_liters' => 'required|numeric|min:1',
            'quota_amount' => 'nullable|numeric|min:0',
            'period_start' => 'sometimes|date',
            'period_end' => 'sometimes|date|after:period_start',
        ]);

        $quota->update($validated);

        return redirect()->route('fuel.quotas')->with('success', 'Quota mis à jour.');
    }

    public function deleteQuota(string $id)
    {
        FuelQuota::findOrFail($id)->delete();

        return redirect()->route('fuel.quotas')->with('success', 'Quota supprimé.');
    }
}
