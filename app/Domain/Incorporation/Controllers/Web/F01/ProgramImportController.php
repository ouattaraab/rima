<?php

namespace App\Domain\Incorporation\Controllers\Web\F01;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Requests\F01\ImportProgramRequest;
use App\Domain\Incorporation\Services\ProgramImportService;
use App\Domain\Notification\Models\Notification;
use App\Domain\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * F01 - Workflow d'import du programme budgetaire DBCG.
 *
 * Etapes :
 *   1. GET /f01/import          -> ecran upload
 *   2. POST /f01/import/preview -> parse + validation sans ecriture
 *   3. POST /f01/import/commit  -> persiste (si pas de blocking)
 *   4. GET /f01/template        -> telecharge template Excel
 */
class ProgramImportController extends Controller
{
    public function __construct(
        protected ProgramImportService $service,
    ) {
    }

    public function form(): View
    {
        $suggestedYear = (int) date('Y');
        return view('f01.import', compact('suggestedYear'));
    }

    public function preview(ImportProgramRequest $request): View|RedirectResponse
    {
        $file = $request->file('file');
        $year = (int) $request->input('exercise_year');

        // Verif unicite exercice (RG-F01-01)
        if (Program::where('exercise_year', $year)->exists()) {
            return back()
                ->withInput()
                ->with('error', "Un programme existe deja pour l'exercice {$year} (RG-F01-01). Rendez-vous sur le programme existant pour completer l'import.");
        }

        $preview = $this->service->preview($file, $year);

        // Stockage temporaire du fichier pour commit
        $stored = $file->storeAs(
            'imports/f01',
            'program-' . $year . '-' . now()->format('YmdHis') . '.xlsx'
        );

        // Session snapshot pour commit
        session([
            'f01.import.preview' => $preview,
            'f01.import.file_path' => $stored,
            'f01.import.form_data' => [
                'exercise_year' => $year,
                'budget_reference' => $request->input('budget_reference'),
                'dg_decision_reference' => $request->input('dg_decision_reference'),
                'dg_decision_date' => $request->input('dg_decision_date'),
                'notified_amount' => $request->input('notified_amount'),
            ],
        ]);

        return view('f01.preview', [
            'preview' => $preview,
            'form_data' => session('f01.import.form_data'),
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $preview = session('f01.import.preview');
        $formData = session('f01.import.form_data');
        $filePath = session('f01.import.file_path');

        if (!$preview || !$formData) {
            return redirect()
                ->route('f01.import.form')
                ->with('error', "Session d'import expiree. Merci de reprendre.");
        }

        if (($preview['blocking'] ?? false) === true && !$request->boolean('skip_blocking_rows')) {
            return back()->with('error', "Erreurs bloquantes detectees. Cochez 'importer les lignes valides uniquement' pour continuer ou corrigez le fichier.");
        }

        $program = $this->service->commit($formData, $preview, $filePath);

        // Nettoyage session
        session()->forget(['f01.import.preview', 'f01.import.form_data', 'f01.import.file_path']);

        $linesCreated = $preview['row_count'] - $preview['error_count'];

        // Notification rapport d'import -> Gestionnaire DBCG (p.23 CDC)
        $this->notifyImportReport($program, $preview, $linesCreated);

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Programme {$program->exercise_year} importe : {$linesCreated} lignes creees"
                . ($preview['warning_count'] > 0 ? " ({$preview['warning_count']} avec anomalies non bloquantes)" : "")
                . ".");
    }

    /**
     * BPMN F01 CDC p.23 : apres l'analyse, le Gestionnaire DBCG peut corriger
     * en ligne les lignes rejetees et les re-evaluer, sans reimporter un fichier.
     *
     * GET /f01/import/correct-inline -> table editable des lignes rejetees
     */
    public function correctInline(): View|RedirectResponse
    {
        $preview = session('f01.import.preview');
        $formData = session('f01.import.form_data');

        if (!$preview || !$formData) {
            return redirect()
                ->route('f01.import.form')
                ->with('error', "Session d'import expiree. Merci de reprendre.");
        }

        $rejected = array_values(array_filter(
            $preview['rows'] ?? [],
            fn ($r) => ($r['status'] ?? null) === 'blocking'
        ));

        return view('f01.correct_inline', [
            'preview' => $preview,
            'form_data' => $formData,
            'rejected' => $rejected,
        ]);
    }

    /**
     * POST /f01/import/correct-inline -> applique les corrections aux lignes
     * rejetees, re-evalue le preview complet, retourne a l'ecran d'apercu.
     */
    public function applyInlineCorrections(Request $request): RedirectResponse
    {
        $preview = session('f01.import.preview');
        $formData = session('f01.import.form_data');

        if (!$preview || !$formData) {
            return redirect()
                ->route('f01.import.form')
                ->with('error', "Session d'import expiree. Merci de reprendre.");
        }

        $corrections = $request->input('rows', []);
        if (!is_array($corrections)) {
            return back()->with('error', "Aucune correction a appliquer.");
        }

        // On fusionne les corrections dans les data des lignes du preview, puis
        // on relance l'evaluation via le service pour re-appliquer tous les
        // controles CT-F01-01 a CT-F01-08.
        foreach ($preview['rows'] as $i => $row) {
            if (($row['status'] ?? null) !== 'blocking') {
                continue;
            }
            $rn = $row['row_number'];
            if (!isset($corrections[$rn]) || !is_array($corrections[$rn])) {
                continue;
            }
            $merged = array_merge($row['data'] ?? [], array_map(
                fn ($v) => is_string($v) ? trim($v) : $v,
                $corrections[$rn]
            ));
            $preview['rows'][$i]['data'] = $merged;
        }

        // Re-evaluation : on reconstruit un preview a partir des data corrigees
        $newPreview = $this->service->reEvaluate($preview, (int) $formData['exercise_year']);

        session(['f01.import.preview' => $newPreview]);

        $applied = count($corrections);
        return redirect()
            ->route('f01.import.correct-inline')
            ->with('success', "{$applied} correction(s) appliquee(s). " .
                "{$newPreview['error_count']} ligne(s) encore bloquante(s), " .
                "{$newPreview['valid_count']} valide(s).");
    }

    protected function notifyImportReport(Program $program, array $preview, int $linesCreated): void
    {
        try {
            $recipients = User::role(['agent_dbcg', 'validateur_dbcg'])->get();
            if ($recipients->isEmpty() && Auth::id()) {
                $recipients = User::where('id', Auth::id())->get();
            }
            foreach ($recipients as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'f01.import_report',
                    'title' => "Rapport d'import programme {$program->exercise_year}",
                    'message' => "{$linesCreated} ligne(s) creee(s), "
                        . ($preview['error_count'] ?? 0) . " rejet(s), "
                        . ($preview['warning_count'] ?? 0) . " avertissement(s).",
                    'data' => [
                        'program_id' => $program->id,
                        'row_count' => $preview['row_count'] ?? 0,
                        'valid_count' => $preview['valid_count'] ?? 0,
                        'warning_count' => $preview['warning_count'] ?? 0,
                        'error_count' => $preview['error_count'] ?? 0,
                        'url' => url("/f01/{$program->id}"),
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Telechargement du template Excel. Genere via PhpSpreadsheet a la volee si absent.
     */
    public function template()
    {
        $path = storage_path('app/templates/F01_Programme_Budgetaire_Template.xlsx');

        if (!file_exists($path)) {
            $this->generateTemplate($path);
        }

        return response()->download($path, 'F01_Programme_Budgetaire_Template.xlsx');
    }

    protected function generateTemplate(string $path): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Programme');

        $columns = \App\Domain\Incorporation\Services\ProgramImportService::EXPECTED_COLUMNS;

        foreach ($columns as $i => $name) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) . '1';
            $sheet->setCellValue($cell, $name);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Ligne exemple (ligne 2) - colonnes EXPECTED_COLUMNS
        //   exercice, nature, categorie, type_besoin, type_contrat, code_equipement,
        //   matricule_beneficiaire, direction, structure, ci, date_livraison_souhaitee,
        //   trimestre, quantite, budget_unitaire, modele_budget_code,
        //   vehicule_remplace_chassis, prevision_financement, observations
        $yearShort = substr((string) date('Y'), -2);
        $example = [
            (int) date('Y'),              // exercice
            'Vehicule',                    // nature
            'Berline',                     // categorie
            'extension',                   // type_besoin
            'Flotte',                      // type_contrat (Flotte|Contrat)
            $yearShort . 'DBCA01',         // code_equipement AASUDAnn
            'Pool',                        // matricule_beneficiaire ou "Pool"
            'DBCG',                        // direction
            'DBCG',                        // structure
            'CI001',                       // ci
            now()->addMonths(3)->format('Y-m-d'),
            2,                             // trimestre
            1,                             // quantite
            25000000,                      // budget_unitaire
            '',                            // modele_budget_code
            '',                            // vehicule_remplace_chassis
            'credit_bail',                 // prevision_financement
            'Exemple de ligne a remplacer',
        ];
        foreach ($example as $i => $value) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) . '2';
            $sheet->setCellValue($cell, $value);
        }

        // Sheet Notice - aligne sur CDC Phase 2 v1.0 p.19-23
        $notice = $spreadsheet->createSheet();
        $notice->setTitle('Notice');
        $notice->fromArray([
            ['Format attendu : header ligne 1, donnees a partir de ligne 2.'],
            ['exercice : AAAA, doit etre egal a l\'exercice du programme.'],
            ['nature : Vehicule ou Moto (CDC p.19).'],
            ['categorie : code de la grille VEH-02 (berline, pick-up, SUV, utilitaire, moto).'],
            ['type_besoin : renouvellement ou extension.'],
            ['type_contrat : Flotte ou Contrat (CDC p.19 - SC = Sous Contrat).'],
            ['code_equipement : format AASUDAnn (ex 26SUDA01) ou moto AASUDAnn-NNNN (ex 26SUDA01-0001) ; laisser vide pour un code provisoire auto (RG-F01-12).'],
            ['matricule_beneficiaire : matricule RH (10 car.) OU mention "Pool". Exclusivite stricte (RG-F01-11).'],
            ['direction : code ORG-01.'],
            ['structure : code de la structure/service d\'affectation.'],
            ['ci : centre d\'imputation (max 10 caracteres alphanumeriques).'],
            ['date_livraison_souhaitee : YYYY-MM-DD, doit etre dans le trimestre declare et l\'exercice du programme (CT-F01-04).'],
            ['trimestre : 1, 2, 3 ou 4.'],
            ['quantite : toujours 1 (RG-F01-03).'],
            ['budget_unitaire : FCFA HT, > 0.'],
            ['vehicule_remplace_chassis : chassis du vehicule a remplacer (renouvellement uniquement, CT-F01-05).'],
            ['prevision_financement : credit_bail ou funds_own, optionnel.'],
        ], null, 'A1');

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);
    }
}
