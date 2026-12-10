<?php

namespace App\Domain\Incorporation\Controllers\Web\F06;

use App\Domain\Incorporation\Models\Financing;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F06 §États et reporting :
 *   - Suivi des financements par banque et par commande (agrégé)
 *   - Contrats en attente de signature ou de retour banque
 */
class FinancingReportController extends Controller
{
    /**
     * Agrégé par banque : nombre de financements, montant total, en attente par étape.
     */
    public function byBank(Request $request)
    {
        $rows = DB::table('financings as f')
            ->leftJoin('banks as b', 'b.id', '=', 'f.bank_id')
            ->leftJoin('orders as o', 'o.id', '=', 'f.order_id')
            ->where('f.mode', 'credit_bail')
            ->where('f.approval_status', 'approved')
            ->select(
                DB::raw('COALESCE(b.name, "Banque non attribuée") as bank_name'),
                DB::raw('COUNT(*) as financings_count'),
                DB::raw('SUM(o.total_amount_ttc) as total_amount_ttc'),
                DB::raw('SUM(CASE WHEN f.contract_signed_sodeci_date IS NULL THEN 1 ELSE 0 END) as pending_sodeci_sign'),
                DB::raw('SUM(CASE WHEN f.contract_signed_bank_date IS NULL THEN 1 ELSE 0 END) as pending_bank_sign'),
                DB::raw('SUM(CASE WHEN f.financing_bond_number IS NULL THEN 1 ELSE 0 END) as pending_bond'),
            )
            ->groupBy('bank_name')
            ->orderByDesc('financings_count')
            ->get();

        $financings = Financing::where('mode', 'credit_bail')
            ->where('approval_status', 'approved')
            ->with(['order', 'bank', 'creator'])
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('f06.reports.by-bank', compact('rows', 'financings'));
    }

    /**
     * Contrats en attente de signature SODECI / retour banque / bon de financement.
     */
    public function pending(Request $request)
    {
        $financings = Financing::where('mode', 'credit_bail')
            ->where('approval_status', 'approved')
            ->where(function ($q) {
                $q->whereNull('contract_signed_sodeci_date')
                  ->orWhereNull('contract_signed_bank_date')
                  ->orWhereNull('financing_bond_number');
            })
            ->with(['order', 'bank', 'creator'])
            ->orderBy('contract_received_date')
            ->paginate(30);

        return view('f06.reports.pending', compact('financings'));
    }

    /**
     * Export CSV du suivi par banque.
     */
    public function exportByBankCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Banque', 'Financements', 'Montant TTC FCFA', 'En attente signature SODECI', 'En attente signature banque', 'En attente bon financement'], ';');

            DB::table('financings as f')
                ->leftJoin('banks as b', 'b.id', '=', 'f.bank_id')
                ->leftJoin('orders as o', 'o.id', '=', 'f.order_id')
                ->where('f.mode', 'credit_bail')
                ->where('f.approval_status', 'approved')
                ->select(
                    DB::raw('COALESCE(b.name, "Non attribuée") as bank_name'),
                    DB::raw('COUNT(*) as c'),
                    DB::raw('SUM(o.total_amount_ttc) as amt'),
                    DB::raw('SUM(CASE WHEN f.contract_signed_sodeci_date IS NULL THEN 1 ELSE 0 END) as s1'),
                    DB::raw('SUM(CASE WHEN f.contract_signed_bank_date IS NULL THEN 1 ELSE 0 END) as s2'),
                    DB::raw('SUM(CASE WHEN f.financing_bond_number IS NULL THEN 1 ELSE 0 END) as sb'),
                )
                ->groupBy('bank_name')
                ->orderByDesc('c')
                ->chunk(100, function ($chunk) use ($out) {
                    foreach ($chunk as $r) {
                        fputcsv($out, [$r->bank_name, $r->c, number_format((float) $r->amt, 0, '.', ''), $r->s1, $r->s2, $r->sb], ';');
                    }
                });
            fclose($out);
        }, 'f06_par_banque_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
