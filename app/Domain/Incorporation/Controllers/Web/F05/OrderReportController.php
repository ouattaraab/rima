<?php

namespace App\Domain\Incorporation\Controllers\Web\F05;

use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderLine;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F05 §États et reporting :
 *   - Registre des lettres de commande (vue + CSV)
 *   - Commandes en retard (vue)
 *   - Quantités restant à commander vs programme (vue)
 */
class OrderReportController extends Controller
{
    /**
     * Registre des lettres : numéro, version, concessionnaire, montant, dates.
     */
    public function registry(Request $request)
    {
        $query = Order::with('creator')
            ->withCount('lines')
            ->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            if (in_array($status, Order::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        $orders = $query->paginate(50)->withQueryString();

        return view('f05.reports.registry', compact('orders', 'status'));
    }

    /**
     * Export CSV du registre (mêmes filtres que la vue).
     */
    public function exportRegistryCsv(Request $request): StreamedResponse
    {
        $query = Order::query()->orderByDesc('created_at');
        if ($status = $request->query('status')) {
            if (in_array($status, Order::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM UTF-8
            fputcsv($out, [
                'Numéro', 'Version courante', 'Concessionnaire', 'Statut',
                'Mode financement', 'Montant HT FCFA', 'Montant TTC FCFA',
                'Date envoi', 'Date AR', 'Date livraison cible', 'Créée le',
            ], ';');
            $query->chunk(200, function ($chunk) use ($out) {
                foreach ($chunk as $o) {
                    fputcsv($out, [
                        $o->order_number,
                        'v' . $o->current_version,
                        $o->dealer_id,
                        $o->status,
                        $o->financing_mode,
                        number_format((float) $o->total_amount_ht, 0, '.', ''),
                        number_format((float) $o->total_amount_ttc, 0, '.', ''),
                        optional($o->sent_date)->format('Y-m-d') ?? '',
                        optional($o->ack_received_date)->format('Y-m-d') ?? '',
                        optional($o->expected_delivery_date)->format('Y-m-d') ?? '',
                        $o->created_at->format('Y-m-d H:i'),
                    ], ';');
                }
            });
            fclose($out);
        }, 'f05_registre_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Commandes en retard : status active ET expected_delivery_date < today ET pas delivered.
     */
    public function lateDeliveries()
    {
        $orders = Order::whereIn('status', ['sent', 'ack_received'])
            ->whereNotNull('expected_delivery_date')
            ->whereDate('expected_delivery_date', '<', now())
            ->with('creator')
            ->withCount('lines')
            ->orderBy('expected_delivery_date')
            ->paginate(50);

        return view('f05.reports.late', compact('orders'));
    }

    /**
     * Quantités restant à commander : lignes de programme validées (sourcing validé)
     * mais sans order_line active.
     */
    public function pendingQuantities()
    {
        // ProgramLines avec sourcing validated mais pas d'order_line active
        $pending = ProgramLine::query()
            ->whereHas('sourcing', fn ($q) => $q->where('status', 'validated'))
            ->whereDoesntHave('orderLine', fn ($q) =>
                $q->whereHas('order', fn ($qo) => $qo->whereNotIn('status', ['cancelled']))
            )
            ->with(['program', 'sourcing'])
            ->orderBy('equipment_code')
            ->paginate(50);

        // Totaux par exercice
        $totals = DB::table('program_lines as pl')
            ->join('vehicle_programs as p', 'p.id', '=', 'pl.program_id')
            ->leftJoin('sourcings as s', 's.program_line_id', '=', 'pl.id')
            ->whereNotNull('s.id')
            ->where('s.status', 'validated')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('order_lines as ol')
                  ->join('orders as o', 'o.id', '=', 'ol.order_id')
                  ->whereColumn('ol.program_line_id', 'pl.id')
                  ->whereNotIn('o.status', ['cancelled']);
            })
            ->select('p.exercise_year', DB::raw('COUNT(*) as pending_count'), DB::raw('SUM(pl.unit_budget * pl.quantity) as pending_amount'))
            ->groupBy('p.exercise_year')
            ->orderByDesc('p.exercise_year')
            ->get();

        return view('f05.reports.pending', compact('pending', 'totals'));
    }
}
