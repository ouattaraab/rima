<?php

namespace App\Domain\Incorporation\Controllers\Web\F08;

use App\Domain\Incorporation\Models\Registration;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F08 — Reporting §États CDC.
 *  1. Véhicules en immatriculation provisoire avec date d'expiration
 *  2. Véhicules en immatriculations définitives
 */
class RegistrationReportController extends Controller
{
    public function provisionals(Request $request): View
    {
        $from = $request->query('from', Carbon::now()->subMonths(6)->toDateString());
        $to = $request->query('to', Carbon::now()->addMonths(3)->toDateString());

        $query = Registration::with('vehicle')
            ->where('type', 'provisional')
            ->whereBetween('validity_end', [$from, $to]);

        $registrations = $query->orderBy('validity_end')->paginate(50)->withQueryString();
        $today = Carbon::today();
        $counts = [
            'active' => Registration::where('type', 'provisional')->whereDate('validity_end', '>=', $today)->count(),
            'expired' => Registration::where('type', 'provisional')->whereDate('validity_end', '<', $today)->count(),
            'expiring_30' => Registration::where('type', 'provisional')
                ->whereDate('validity_end', '>=', $today)
                ->whereDate('validity_end', '<=', $today->copy()->addDays(30))
                ->count(),
        ];

        return view('f08.reports.provisionals', compact('registrations', 'from', 'to', 'counts'));
    }

    public function definitives(Request $request): View
    {
        $from = $request->query('from', Carbon::now()->subYear()->toDateString());
        $to = $request->query('to', Carbon::now()->toDateString());
        $status = $request->query('status');

        $query = Registration::with(['vehicle', 'verifier'])
            ->where('type', 'definitive')
            ->whereBetween('issue_date', [$from, $to]);

        if ($status && in_array($status, ['pending_dbcg', 'verified', 'rejected_by_dbcg'], true)) {
            $query->where('workflow_status', $status);
        }

        $registrations = $query->orderByDesc('issue_date')->paginate(50)->withQueryString();

        $counts = [
            'pending' => Registration::where('type', 'definitive')->where('workflow_status', Registration::STATUS_PENDING_DBCG)->count(),
            'verified' => Registration::where('type', 'definitive')->where('workflow_status', Registration::STATUS_VERIFIED)->count(),
            'rejected' => Registration::where('type', 'definitive')->where('workflow_status', Registration::STATUS_REJECTED_BY_DBCG)->count(),
        ];

        return view('f08.reports.definitives', compact('registrations', 'from', 'to', 'status', 'counts'));
    }

    public function exportProvisionalsCsv(Request $request): StreamedResponse
    {
        $from = $request->query('from', Carbon::now()->subMonths(6)->toDateString());
        $to = $request->query('to', Carbon::now()->addMonths(3)->toDateString());

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Numéro provisoire', 'Châssis', 'Date émission', 'Fin validité', 'Jours restants', 'Doc joint', 'Statut véhicule']);
            Registration::with('vehicle')
                ->where('type', 'provisional')
                ->whereBetween('validity_end', [$from, $to])
                ->orderBy('validity_end')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        $days = $r->validity_end ? Carbon::now()->diffInDays($r->validity_end, false) : null;
                        fputcsv($out, [
                            $r->number,
                            $r->vehicle?->chassis_number,
                            $r->issue_date?->toDateString(),
                            $r->validity_end?->toDateString(),
                            $days !== null ? (int) $days : '',
                            $r->document_path ? 'oui' : 'non',
                            $r->vehicle?->current_status ?: $r->vehicle?->status,
                        ]);
                    }
                });
            fclose($out);
        }, 'provisoires_' . $from . '_' . $to . '.csv', ['Content-Type' => 'text/csv']);
    }
}
