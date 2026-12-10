<?php

namespace App\Domain\Incorporation\Controllers\Web\F07;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\DeliveryReserve;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderLine;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F07 — Reporting §États CDC.
 *  1. Véhicules réceptionnés par période / concessionnaire / commande
 *  2. Réserves ouvertes et levées
 *  3. Délais commande → livraison (moyenne, min, max)
 */
class DeliveryReportController extends Controller
{
    public function byPeriod(Request $request): View
    {
        $from = $request->query('from', Carbon::now()->startOfYear()->toDateString());
        $to = $request->query('to', Carbon::now()->toDateString());
        $dealerId = $request->query('dealer_id');
        $orderId = $request->query('order_id');

        $query = Delivery::with(['programLine', 'vehicle', 'programLine.orderLine.order'])
            ->whereBetween('delivery_date', [$from, $to])
            ->where('status', 'validated');

        if ($dealerId) {
            $query->whereHas('programLine.orderLine.order', fn ($q) => $q->where('dealer_id', $dealerId));
        }
        if ($orderId) {
            $query->whereHas('programLine.orderLine', fn ($q) => $q->where('order_id', $orderId));
        }

        $deliveries = $query->orderByDesc('delivery_date')->paginate(50)->withQueryString();
        $total = (clone $query)->count();

        return view('f07.reports.by-period', compact('deliveries', 'total', 'from', 'to', 'dealerId', 'orderId'));
    }

    public function reserves(Request $request): View
    {
        $status = $request->query('status', 'open');

        $query = DeliveryReserve::with(['delivery.programLine', 'delivery.vehicle'])
            ->orderByDesc('created_at');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $reserves = $query->paginate(50)->withQueryString();

        $counts = [
            'open' => DeliveryReserve::where('status', 'open')->count(),
            'lifted' => DeliveryReserve::where('status', 'lifted')->count(),
        ];

        return view('f07.reports.reserves', compact('reserves', 'counts', 'status'));
    }

    public function delays(Request $request): View
    {
        $from = $request->query('from', Carbon::now()->subMonths(6)->toDateString());
        $to = $request->query('to', Carbon::now()->toDateString());

        $rows = Delivery::join('program_lines', 'program_lines.id', '=', 'deliveries.program_line_id')
            ->join('order_lines', 'order_lines.program_line_id', '=', 'program_lines.id')
            ->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->whereBetween('deliveries.delivery_date', [$from, $to])
            ->where('deliveries.status', 'validated')
            ->whereNotNull('orders.sent_date')
            ->selectRaw('
                orders.id as order_id,
                orders.order_number,
                orders.sent_date,
                MIN(deliveries.delivery_date) as first_delivery,
                MAX(deliveries.delivery_date) as last_delivery,
                COUNT(deliveries.id) as deliveries_count,
                AVG(DATEDIFF(deliveries.delivery_date, orders.sent_date)) as avg_days
            ')
            ->groupBy('orders.id', 'orders.order_number', 'orders.sent_date')
            ->orderByDesc('last_delivery')
            ->get();

        $globalAvg = $rows->avg('avg_days');
        $globalMin = $rows->min('avg_days');
        $globalMax = $rows->max('avg_days');

        return view('f07.reports.delays', compact('rows', 'from', 'to', 'globalAvg', 'globalMin', 'globalMax'));
    }

    public function exportByPeriodCsv(Request $request): StreamedResponse
    {
        $from = $request->query('from', Carbon::now()->startOfYear()->toDateString());
        $to = $request->query('to', Carbon::now()->toDateString());

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date réception', 'N° châssis', 'Immatriculation', 'Modèle commandé', 'Commande', 'Programme', 'BL', 'Statut véhicule']);
            Delivery::with(['programLine.orderLine.order', 'vehicle'])
                ->whereBetween('delivery_date', [$from, $to])
                ->where('status', 'validated')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $d) {
                        fputcsv($out, [
                            optional($d->delivery_date)->toDateString(),
                            $d->chassis_number,
                            $d->final_plate ?: $d->provisional_plate,
                            $d->programLine?->budgeted_model_label,
                            $d->programLine?->orderLine?->order?->order_number,
                            $d->programLine?->program_id,
                            $d->delivery_bl_number,
                            $d->vehicle?->status,
                        ]);
                    }
                });
            fclose($out);
        }, 'receptions_' . $from . '_' . $to . '.csv', ['Content-Type' => 'text/csv']);
    }
}
