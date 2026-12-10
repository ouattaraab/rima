<?php

namespace App\Domain\Referential\Controllers\Web\F42;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F42 - §États et reporting (5 vues CDC).
 */
class ReferentialReportController extends Controller
{
    /**
     * §État 1 : Catalogue des référentiels avec propriétaire métier et nombre de valeurs.
     */
    public function catalog(): View
    {
        $rows = Referential::query()
            ->withCount([
                'values as values_total',
                'values as values_active' => fn ($q) => $q->where('status', 'active'),
                'values as values_scheduled' => fn ($q) => $q->where('status', 'scheduled'),
            ])
            ->orderBy('family')
            ->orderBy('code')
            ->get();

        return view('f42.reports.catalog', compact('rows'));
    }

    /**
     * §État 2 : Valeurs en vigueur à une date donnée.
     */
    public function inForceAt(Request $request): View
    {
        $atDate = $request->query('at_date', CarbonImmutable::today()->toDateString());
        $date = CarbonImmutable::parse($atDate)->startOfDay();

        $rows = ReferentialValue::with('referential')
            ->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            })
            ->where('status', 'active')
            ->orderBy('referential_id')
            ->orderBy('code')
            ->get();

        return view('f42.reports.in_force', compact('rows', 'atDate'));
    }

    /**
     * §État 3 : Historique des versions par donnée, avec dates d'effet.
     */
    public function history(Request $request): View
    {
        $referentialCode = $request->query('referential_code');
        $valueCode = $request->query('value_code');

        $referential = $referentialCode ? Referential::where('code', $referentialCode)->first() : null;

        $versions = collect();
        if ($referential) {
            $query = ReferentialValue::with('referential')
                ->where('referential_id', $referential->id);
            if ($valueCode) {
                $query->where('code', $valueCode);
            }
            $versions = $query->orderBy('code')->orderBy('effective_from')->get();
        }

        $referentials = Referential::orderBy('code')->get(['id', 'code', 'label']);

        return view('f42.reports.history', compact('versions', 'referential', 'referentials', 'referentialCode', 'valueCode'));
    }

    /**
     * §État 4 : Valeurs programmées (scheduled) et valeurs arrivant en fin d'effet.
     */
    public function scheduledAndEnding(Request $request): View
    {
        $horizonDays = (int) ($request->query('horizon_days') ?: 60);
        $horizon = CarbonImmutable::today()->addDays($horizonDays);

        $scheduled = ReferentialValue::with('referential')
            ->where('status', 'scheduled')
            ->orderBy('effective_from')
            ->get();

        $endingSoon = ReferentialValue::with('referential')
            ->where('status', 'active')
            ->whereNotNull('effective_to')
            ->where('effective_to', '<=', $horizon)
            ->where('effective_to', '>=', CarbonImmutable::today())
            ->orderBy('effective_to')
            ->get()
            ->map(function ($v) {
                $v->has_next = ReferentialValue::where('referential_id', $v->referential_id)
                    ->where('code', $v->code)
                    ->where('status', 'scheduled')
                    ->where('effective_from', '>', $v->effective_to)
                    ->exists();
                return $v;
            });

        return view('f42.reports.scheduled_ending', compact('scheduled', 'endingSoon', 'horizonDays'));
    }

    /**
     * §État 5 : Journal des modifications exportable (auteur, date, motif, avant / après).
     */
    public function journal(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $referentialCode = $request->query('referential_code');

        $query = ReferentialValueVersion::with(['referentialValue.referential', 'changer']);

        if ($from) {
            $query->whereDate('changed_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('changed_at', '<=', $to);
        }
        if ($referentialCode) {
            $query->whereHas('referentialValue.referential', fn ($q) => $q->where('code', $referentialCode));
        }

        if ($request->query('export') === 'csv') {
            return $this->exportJournalCsv($query->orderByDesc('changed_at')->get());
        }

        $versions = $query->orderByDesc('changed_at')->paginate(50)->withQueryString();
        $referentials = Referential::orderBy('code')->get(['code', 'label']);

        return view('f42.reports.journal', compact('versions', 'referentials', 'from', 'to', 'referentialCode'));
    }

    /**
     * Export CSV du journal avec BOM UTF-8 (P2-19).
     */
    protected function exportJournalCsv($versions)
    {
        $filename = 'f42_journal_' . now()->format('Ymd_His') . '.csv';
        return response()->streamDownload(function () use ($versions) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8
            fputcsv($out, ['Date', 'Action', 'Référentiel', 'Code valeur', 'Auteur', 'Motif', 'Snapshot'], ';');
            foreach ($versions as $v) {
                fputcsv($out, [
                    $v->changed_at?->format('Y-m-d H:i:s'),
                    $v->change_type,
                    optional($v->referentialValue?->referential)->code,
                    optional($v->referentialValue)->code,
                    optional($v->changer)->username ?? $v->changed_by,
                    $v->motif,
                    is_array($v->version_data) ? json_encode($v->version_data, JSON_UNESCAPED_UNICODE) : $v->version_data,
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
