<?php

namespace App\Domain\Incorporation\Controllers\Web\F04;

use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Incorporation\Services\SourcingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F04 §États et reporting :
 *   - Tableau comparatif modèles & prix (CSV par sourcing)
 *   - Synthèse de validation DLA-DCGFL-DBCG (Word par sourcing)
 *   - État des écarts prix & calendrier (vue + CSV globale)
 */
class SourcingReportController extends Controller
{
    public function __construct(protected PrmResolver $prm)
    {
    }

    /**
     * Vue consolidée des écarts prix (|variance| > seuil) et calendrier (retard > 0).
     * Filtres : exercice, direction (via program_line).
     */
    public function variances(Request $request)
    {
        $threshold = $this->prm->priceVarianceThresholdPercent();

        $query = Sourcing::query()
            ->with('programLine')
            ->where(function ($q) use ($threshold) {
                $q->whereRaw('ABS(COALESCE(budgetary_price_variance, 0)) > ?', [$threshold])
                  ->orWhere('target_delivery_variance_days', '>', 0);
            })
            ->orderByDesc('created_at');

        if ($year = $request->integer('year')) {
            $query->whereHas('programLine.program', fn ($q) => $q->where('exercise_year', $year));
        }

        $sourcings = $query->paginate(50)->withQueryString();

        $years = \App\Domain\Incorporation\Models\Program::query()
            ->distinct()
            ->orderByDesc('exercise_year')
            ->pluck('exercise_year');

        return view('f04.reports.variances', compact('sourcings', 'threshold', 'years'));
    }

    /**
     * Export CSV de l'état des écarts (filtres identiques à la vue).
     */
    public function exportVariancesCsv(Request $request): StreamedResponse
    {
        $threshold = $this->prm->priceVarianceThresholdPercent();

        $query = Sourcing::query()
            ->with(['programLine.program'])
            ->where(function ($q) use ($threshold) {
                $q->whereRaw('ABS(COALESCE(budgetary_price_variance, 0)) > ?', [$threshold])
                  ->orWhere('target_delivery_variance_days', '>', 0);
            })
            ->orderByDesc('created_at');

        if ($year = $request->integer('year')) {
            $query->whereHas('programLine.program', fn ($q) => $q->where('exercise_year', $year));
        }

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel FR
            fputcsv($out, [
                'Code équipement', 'Exercice', 'Modèle budgété', 'Modèle retenu',
                'Prix budgétaire FCFA', 'Prix retenu FCFA',
                'Écart prix %', 'Écart calendrier (jours)',
                'Date cible DBCG', 'Date annoncée concessionnaire',
                'Statut', 'Session validée le',
            ], ';');
            $query->chunk(200, function ($chunk) use ($out) {
                foreach ($chunk as $s) {
                    fputcsv($out, [
                        $s->programLine?->equipment_code ?? '—',
                        $s->programLine?->program?->exercise_year ?? '—',
                        $s->budgeted_model_code ?? '—',
                        $s->proposed_model_code ?? '—',
                        (string) ($s->programLine?->unit_budget ?? ''),
                        (string) $s->retained_price,
                        is_null($s->budgetary_price_variance) ? '' : number_format((float) $s->budgetary_price_variance, 2, '.', ''),
                        $s->target_delivery_variance_days ?? '',
                        optional($s->programLine?->desired_delivery_date)->format('Y-m-d') ?? '',
                        optional($s->announced_delivery_date)->format('Y-m-d') ?? '',
                        $s->status,
                        optional($s->validation_session_date)->format('Y-m-d') ?? '',
                    ], ';');
                }
            });
            fclose($out);
        }, 'f04_ecarts_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export CSV du tableau comparatif d'un sourcing (toutes offres + retenue).
     */
    public function exportComparisonCsv(Sourcing $sourcing): StreamedResponse
    {
        $sourcing->load('programLine', 'offers');

        return response()->streamDownload(function () use ($sourcing) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Ligne', 'Budget unitaire FCFA',
                'Concessionnaire', 'Modèle', 'Prix HT FCFA', 'Prix TTC FCFA',
                'Délai (sem.)', 'Garantie (mois)', 'Garantie (km)',
                'Pièce offre', 'Pro forma', 'Fiche technique', 'Retenue',
            ], ';');
            foreach ($sourcing->offers as $o) {
                fputcsv($out, [
                    $sourcing->programLine?->equipment_code ?? '—',
                    (string) ($sourcing->programLine?->unit_budget ?? ''),
                    $o->options_json['dealer_name'] ?? '—',
                    $o->model_code,
                    (string) $o->price_ht,
                    (string) ($o->price_ttc ?? ''),
                    (string) ($o->delivery_lead_weeks ?? ''),
                    (string) ($o->warranty_duration_months ?? ''),
                    (string) ($o->warranty_km ?? ''),
                    $o->offer_path ? 'Oui' : 'Non',
                    $o->pro_forma_path ? 'Oui' : 'Non',
                    $o->technical_sheet_path ? 'Oui' : 'Non',
                    $o->is_retained ? 'Oui' : 'Non',
                ], ';');
            }
            fclose($out);
        }, 'f04_comparatif_'.($sourcing->programLine?->equipment_code ?? $sourcing->id).'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * RG-F04-05 : « PRIMA génère la synthèse de validation ».
     * Génère à la volée un document Word récapitulant la séance tripartite.
     */
    public function downloadSynthesis(Sourcing $sourcing)
    {
        if ($sourcing->status !== 'validated') {
            abort(400, 'La synthèse n\'est disponible qu\'après validation du sourcing.');
        }

        $sourcing->load('programLine', 'offers', 'validator');

        $pw = new PhpWord();
        $pw->setDefaultFontName('Calibri');
        $pw->setDefaultFontSize(11);
        $pw->addTitleStyle(1, ['bold' => true, 'size' => 18, 'color' => '0D6E40'], ['spaceAfter' => 180]);
        $pw->addTitleStyle(2, ['bold' => true, 'size' => 13, 'color' => '115B3F'], ['spaceBefore' => 240, 'spaceAfter' => 80]);
        $pw->addTableStyle('T1',
            ['borderSize' => 6, 'borderColor' => 'CCCCCC', 'cellMargin' => 80, 'alignment' => JcTable::CENTER],
            ['bgColor' => '0D6E40']);

        $section = $pw->addSection([
            'marginTop' => Converter::cmToTwip(2),
            'marginBottom' => Converter::cmToTwip(2),
            'marginLeft' => Converter::cmToTwip(2),
            'marginRight' => Converter::cmToTwip(2),
        ]);
        $section->addText('SODECI — PRIMA Phase 2', ['bold' => true, 'size' => 11, 'color' => '0D6E40'], ['alignment' => Jc::CENTER]);
        $section->addText('Synthèse de validation F04 — séance DLA / DCGFL / DBCG', ['bold' => true, 'size' => 16], ['alignment' => Jc::CENTER, 'spaceAfter' => 240]);

        // Métadonnées
        $section->addTitle('1. Identification', 2);
        $t = $section->addTable('T1');
        $meta = [
            'Ligne programme' => $sourcing->programLine?->equipment_code ?? '—',
            'Programme (exercice)' => $sourcing->programLine?->program?->exercise_year ?? '—',
            'Quantité programmée' => (string) ($sourcing->programLine?->quantity ?? '—'),
            'Quantité validée (RG-F04-07)' => (string) ($sourcing->validated_quantity ?? '—'),
            'Date de séance' => optional($sourcing->validation_session_date)->format('d/m/Y') ?? '—',
            'Validé par' => trim(($sourcing->validator?->first_name ?? '') . ' ' . ($sourcing->validator?->last_name ?? '')) ?: ($sourcing->validator?->username ?? '—'),
            'Validé le' => optional($sourcing->validated_at)->format('d/m/Y H:i') ?? '—',
        ];
        foreach ($meta as $k => $v) {
            $t->addRow();
            $c = $t->addCell(4800, ['bgColor' => 'F6F3E8']); $c->addText($k, ['bold' => true, 'size' => 10]);
            $c = $t->addCell(6000); $c->addText($v, ['size' => 10]);
        }

        // Participants
        $section->addTitle('2. Participants (RG-F04-05)', 2);
        $byDir = ['DLA' => [], 'DCGFL' => [], 'DBCG' => []];
        foreach (($sourcing->validation_participants ?? []) as $p) {
            if (is_array($p) && !empty($p['direction']) && array_key_exists($p['direction'], $byDir)) {
                $byDir[$p['direction']][] = $p['name'] ?? ($p['user_id'] ?? '—');
            }
        }
        $t = $section->addTable('T1');
        $t->addRow(360, ['bgColor' => '0D6E40']);
        foreach (['Direction', 'Représentant(s)'] as $h) { $t->addCell(2500)->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 10]); }
        foreach ($byDir as $direction => $names) {
            $t->addRow();
            $c = $t->addCell(2500); $c->addText($direction, ['bold' => true, 'size' => 10]);
            $c = $t->addCell(8300); $c->addText(implode(', ', $names) ?: '—', ['size' => 10]);
        }

        // Décision modèle et prix
        $section->addTitle('3. Décision — modèle retenu, prix et calendrier', 2);
        $t = $section->addTable('T1');
        $decision = [
            'Modèle budgété' => $sourcing->budgeted_model_code ?? '—',
            'Modèle retenu' => $sourcing->proposed_model_code ?? '—',
            'Motif changement (CT-F04-01)' => SourcingService::CHANGE_MOTIF_CODES[$sourcing->change_motif_code] ?? '—',
            'Prix retenu HT FCFA' => number_format((float) $sourcing->retained_price, 0, ',', ' '),
            'Prix budgétaire HT FCFA' => number_format((float) ($sourcing->programLine?->unit_budget ?? 0), 0, ',', ' '),
            'Écart prix (RG-F04-04)' => is_null($sourcing->budgetary_price_variance) ? '—' : number_format((float) $sourcing->budgetary_price_variance, 2) . ' %',
            'Date cible DBCG' => optional($sourcing->programLine?->desired_delivery_date)->format('d/m/Y') ?? '—',
            'Date annoncée concessionnaire' => optional($sourcing->announced_delivery_date)->format('d/m/Y') ?? '—',
            'Écart calendrier (CT-F04-04)' => is_int($sourcing->target_delivery_variance_days) ? ($sourcing->target_delivery_variance_days . ' jour(s)') : '—',
        ];
        foreach ($decision as $k => $v) {
            $t->addRow();
            $c = $t->addCell(4800, ['bgColor' => 'F6F3E8']); $c->addText($k, ['bold' => true, 'size' => 10]);
            $c = $t->addCell(6000); $c->addText($v, ['size' => 10]);
        }

        // Tableau comparatif
        $section->addTitle('4. Tableau comparatif des offres soumises', 2);
        $t = $section->addTable('T1');
        $t->addRow(360, ['bgColor' => '0D6E40']);
        foreach (['Concessionnaire', 'Modèle', 'Prix HT', 'Délai (sem.)', 'Garantie', 'Retenue'] as $h) {
            $t->addCell(1800)->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 10]);
        }
        foreach ($sourcing->offers as $o) {
            $t->addRow();
            $t->addCell(1800)->addText($o->options_json['dealer_name'] ?? '—', ['size' => 9]);
            $t->addCell(1800)->addText($o->model_code, ['size' => 9]);
            $t->addCell(1800)->addText(number_format((float) $o->price_ht, 0, ',', ' '), ['size' => 9]);
            $t->addCell(1800)->addText((string) ($o->delivery_lead_weeks ?? '—'), ['size' => 9]);
            $t->addCell(1800)->addText($o->warranty_duration_months ? ($o->warranty_duration_months . ' mois') : '—', ['size' => 9]);
            $t->addCell(1800)->addText($o->is_retained ? 'Oui' : 'Non', ['size' => 9, 'bold' => (bool) $o->is_retained]);
        }

        // Notes
        $section->addTitle('5. Notes de la séance', 2);
        $section->addText($sourcing->comparison_notes ?: '—', ['size' => 10], ['alignment' => Jc::BOTH]);

        $section->addTextBreak(2);
        $section->addText('Document généré automatiquement par PRIMA le ' . now()->format('d/m/Y à H:i'), ['italic' => true, 'size' => 9, 'color' => '888888'], ['alignment' => Jc::CENTER]);

        $filename = 'F04_synthese_' . ($sourcing->programLine?->equipment_code ?? $sourcing->id) . '.docx';
        return response()->streamDownload(function () use ($pw) {
            IOFactory::createWriter($pw, 'Word2007')->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }
}
