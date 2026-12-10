<?php

namespace App\Domain\Compliance\Controllers\Web;

use App\Domain\Compliance\Exports\ViolationsExport;
use App\Domain\Compliance\Models\ComplianceAlert;
use App\Domain\Compliance\Models\Violation;
use App\Domain\Compliance\Requests\StoreViolationRequest;
use App\Domain\Compliance\Requests\UpdateViolationRequest;
use App\Domain\Compliance\Services\ComplianceService;
use App\Domain\Referential\Models\Direction;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ComplianceController extends Controller
{
    public function __construct(protected ComplianceService $complianceService) {}

    // -- Dashboard -------------------------------------------------------
    public function dashboard()
    {
        $alertsSummary = $this->complianceService->getAlertsSummary();
        $criticalAlerts = ComplianceAlert::with('vehicle')
            ->unresolved()
            ->whereIn('compliance_alerts.severity', ['critical', 'expired'])
            ->orderBy('compliance_alerts.days_remaining')
            ->limit(10)
            ->get();
        $unpaidCount = Violation::unpaid()->count();
        $unpaidViolations = Violation::with('vehicle')
            ->unpaid()
            ->orderByDesc('violations.created_at')
            ->limit(5)
            ->get();

        return view('compliance.dashboard', compact('alertsSummary', 'criticalAlerts', 'unpaidCount', 'unpaidViolations'));
    }

    // -- Alerts ----------------------------------------------------------
    public function alerts(Request $request)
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

        $alerts = $query->orderBy('compliance_alerts.days_remaining')->paginate(20)->withQueryString();

        return view('compliance.alerts', compact('alerts'));
    }

    // -- Resolve Alert ---------------------------------------------------
    public function resolveAlert(string $id)
    {
        $alert = ComplianceAlert::findOrFail($id);
        $alert->update([
            'is_resolved' => true,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);

        return redirect()->route('compliance.alerts')->with('success', 'Alerte marquee comme resolue.');
    }

    // -- Violations list -------------------------------------------------
    public function violations(Request $request)
    {
        $query = Violation::with(['vehicle', 'driver', 'creator']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('violations.reference', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn($v) => $v->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%"));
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

        $violations = $query->orderByDesc('violations.violation_date')->paginate(20)->withQueryString();

        return view('compliance.violations', compact('violations'));
    }

    // -- Create Violation ------------------------------------------------
    public function createViolation()
    {
        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $users = \App\Domain\User\Models\User::orderBy('last_name')->orderBy('first_name')->get();

        return view('compliance.violation-create', compact('vehicles', 'users'));
    }

    // -- Store Violation -------------------------------------------------
    public function storeViolation(StoreViolationRequest $request)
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

        return redirect()->route('compliance.violations')->with('success', 'Infraction creee avec succes.');
    }

    // -- Show Violation --------------------------------------------------
    public function showViolation(string $id)
    {
        $violation = Violation::with(['vehicle', 'driver', 'creator'])->findOrFail($id);

        // Vehicle violation history
        $vehicleHistory = Violation::where('violations.vehicle_id', $violation->vehicle_id)
            ->where('violations.id', '!=', $violation->id)
            ->orderByDesc('violations.violation_date')
            ->limit(10)
            ->get();

        return view('compliance.violation-show', compact('violation', 'vehicleHistory'));
    }

    // -- Edit Violation --------------------------------------------------
    public function editViolation(string $id)
    {
        $violation = Violation::findOrFail($id);
        $vehicles = Vehicle::orderBy('registration_number')
            ->select('id', 'registration_number', 'brand', 'model', 'vehicle_type')
            ->get();
        $users = \App\Domain\User\Models\User::orderBy('last_name')->orderBy('first_name')->get();

        return view('compliance.violation-edit', compact('violation', 'vehicles', 'users'));
    }

    // -- Update Violation ------------------------------------------------
    public function updateViolation(UpdateViolationRequest $request, string $id)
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

        return redirect()->route('compliance.violations.show', $violation->id)->with('success', 'Infraction mise a jour.');
    }

    // -- Delete Violation ------------------------------------------------
    public function deleteViolation(string $id)
    {
        $violation = Violation::findOrFail($id);

        if ($violation->status !== 'draft') {
            return redirect()->route('compliance.violations')->with('error', 'Seuls les brouillons peuvent etre supprimes.');
        }

        $violation->delete();

        return redirect()->route('compliance.violations')->with('success', 'Infraction supprimee.');
    }

    // -- Export Violations -----------------------------------------------
    public function exportViolations(Request $request)
    {
        $filters = $request->only(['type', 'payment_status', 'status', 'vehicle_id', 'from', 'to']);
        $filename = 'violations_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new ViolationsExport($filters), $filename);
    }

    // -- Stats -----------------------------------------------------------
    public function stats(Request $request)
    {
        $filters = [
            'from' => $request->input('from', now()->startOfYear()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'direction_id' => $request->input('direction_id'),
        ];

        $violationStats = $this->complianceService->getViolationStats($filters);
        $violationTrends = $this->complianceService->getViolationTrends($filters);
        $topOffenders = $this->complianceService->getTopOffenders(10, $filters);
        $byDirection = $this->complianceService->getByDirection($filters);
        $alertsSummary = $this->complianceService->getAlertsSummary();
        $directions = Direction::where('is_active', true)->orderBy('name')->get();

        return view('compliance.stats', compact(
            'violationStats', 'violationTrends', 'topOffenders',
            'byDirection', 'alertsSummary', 'directions', 'filters'
        ));
    }
}
