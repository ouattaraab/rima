<?php

namespace App\Domain\Compliance\Controllers\Api;

use App\Domain\Compliance\Exports\ViolationsExport;
use App\Domain\Compliance\Models\ComplianceAlert;
use App\Domain\Compliance\Models\Violation;
use App\Domain\Compliance\Requests\StoreViolationRequest;
use App\Domain\Compliance\Requests\UpdateViolationRequest;
use App\Domain\Compliance\Services\ComplianceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ComplianceController extends Controller
{
    public function __construct(protected ComplianceService $complianceService) {}

    // -- Dashboard -------------------------------------------------------
    public function dashboard(): JsonResponse
    {
        $alertsSummary = $this->complianceService->getAlertsSummary();
        $criticalAlerts = ComplianceAlert::with('vehicle')
            ->unresolved()
            ->whereIn('compliance_alerts.severity', ['critical', 'expired'])
            ->orderBy('compliance_alerts.days_remaining')
            ->limit(10)
            ->get();
        $unpaidCount = Violation::unpaid()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'alerts_summary' => $alertsSummary,
                'critical_alerts' => $criticalAlerts,
                'unpaid_violations_count' => $unpaidCount,
            ],
        ]);
    }

    // -- Alerts ----------------------------------------------------------
    public function alerts(Request $request): JsonResponse
    {
        $query = ComplianceAlert::with('vehicle');

        if ($type = $request->input('type')) {
            $query->forType($type);
        }

        if ($severity = $request->input('severity')) {
            $query->where('compliance_alerts.severity', $severity);
        }

        if ($request->input('resolved') === '1') {
            $query->where('compliance_alerts.is_resolved', true);
        } else {
            $query->unresolved();
        }

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $alerts = $query->orderBy('compliance_alerts.days_remaining')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $alerts->items(),
            'pagination' => [
                'total' => $alerts->total(),
                'per_page' => $alerts->perPage(),
                'current_page' => $alerts->currentPage(),
                'last_page' => $alerts->lastPage(),
            ],
        ]);
    }

    // -- Resolve Alert ---------------------------------------------------
    public function resolveAlert(string $id): JsonResponse
    {
        $alert = ComplianceAlert::findOrFail($id);
        $alert->update([
            'is_resolved' => true,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $alert->fresh()]);
    }

    // -- Violations list -------------------------------------------------
    public function violations(Request $request): JsonResponse
    {
        $query = Violation::with([
            'vehicle:id,registration_number,brand,model',
            'driver:id,name',
            'creator:id,name',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('violations.reference', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn($v) => $v->where('registration_number', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->input('type')) {
            $query->where('violations.type', $type);
        }

        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('violations.payment_status', $paymentStatus);
        }

        if ($from = $request->input('from')) {
            $query->where('violations.violation_date', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->where('violations.violation_date', '<=', $to);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $violations = $query->orderByDesc('violations.violation_date')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $violations->items(),
            'pagination' => [
                'total' => $violations->total(),
                'per_page' => $violations->perPage(),
                'current_page' => $violations->currentPage(),
                'last_page' => $violations->lastPage(),
            ],
        ]);
    }

    // -- Store Violation -------------------------------------------------
    public function storeViolation(StoreViolationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';
        $data['payment_status'] = 'unpaid';
        $data['paid_amount'] = 0;

        // Handle photos upload
        if ($request->hasFile('photos')) {
            $photos = [];
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('violations', 'public');
                $photos[] = $path;
            }
            $data['photos'] = $photos;
        }

        unset($data['photos']);
        $violation = Violation::create(array_merge($data, isset($photos) ? ['photos' => $photos] : []));

        return response()->json([
            'success' => true,
            'data' => $violation->load(['vehicle', 'driver']),
        ], 201);
    }

    // -- Show Violation --------------------------------------------------
    public function showViolation(string $id): JsonResponse
    {
        $violation = Violation::with(['vehicle', 'driver', 'creator'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $violation]);
    }

    // -- Update Violation ------------------------------------------------
    public function updateViolation(UpdateViolationRequest $request, string $id): JsonResponse
    {
        $violation = Violation::findOrFail($id);
        $data = $request->validated();

        // Handle photos upload
        if ($request->hasFile('photos')) {
            $photos = $violation->photos ?? [];
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('violations', 'public');
                $photos[] = $path;
            }
            $data['photos'] = $photos;
        }

        // Auto-set payment_status and status if fully paid
        if (isset($data['paid_amount']) && isset($violation->fine_amount)) {
            $paidAmount = $data['paid_amount'];
            $fineAmount = $data['fine_amount'] ?? $violation->fine_amount;

            if ($paidAmount >= $fineAmount) {
                $data['payment_status'] = 'paid';
                $data['status'] = 'paid';
            } elseif ($paidAmount > 0) {
                $data['payment_status'] = 'partial';
            }
        }

        $violation->update($data);

        return response()->json(['success' => true, 'data' => $violation->fresh()->load(['vehicle', 'driver'])]);
    }

    // -- Delete Violation ------------------------------------------------
    public function deleteViolation(string $id): JsonResponse
    {
        $violation = Violation::findOrFail($id);

        if ($violation->status !== 'draft') {
            return response()->json(['success' => false, 'error' => ['message' => 'Seuls les brouillons peuvent etre supprimes.']], 403);
        }

        $violation->delete();

        return response()->json(['success' => true, 'message' => 'Supprime.']);
    }

    // -- Export Violations -----------------------------------------------
    public function exportViolations(Request $request)
    {
        $filters = $request->only(['type', 'payment_status', 'status', 'vehicle_id', 'from', 'to']);
        return Excel::download(new ViolationsExport($filters), 'violations_' . now()->format('Y-m-d') . '.xlsx');
    }

    // -- Stats -----------------------------------------------------------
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
                'violation_stats' => $this->complianceService->getViolationStats($filters),
                'violation_trends' => $this->complianceService->getViolationTrends($filters),
                'top_offenders' => $this->complianceService->getTopOffenders(10, $filters),
                'by_direction' => $this->complianceService->getByDirection($filters),
                'alerts_summary' => $this->complianceService->getAlertsSummary(),
            ],
        ]);
    }
}
