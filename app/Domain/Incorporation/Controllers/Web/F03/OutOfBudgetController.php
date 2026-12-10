<?php

namespace App\Domain\Incorporation\Controllers\Web\F03;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Requests\F03\StoreOutOfBudgetRequest;
use App\Domain\Incorporation\Requests\F03\UpdateOutOfBudgetRequest;
use App\Domain\Incorporation\Services\OutOfBudgetWorkflowService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutOfBudgetController extends Controller
{
    public function __construct(protected OutOfBudgetWorkflowService $workflow)
    {
    }

    public function index(Request $request): View
    {
        $state = $request->query('state');
        $nature = $request->query('nature');
        $motif = $request->query('motif');
        $direction = $request->query('direction');

        $query = OutOfBudgetRequest::query()
            ->with(['creator', 'dbcgDecider', 'dcgflDecider', 'replacedVehicle'])
            ->orderByDesc('created_at');

        if ($state && in_array($state, OutOfBudgetRequest::STATES, true)) {
            $query->where('state', $state);
        }
        if ($nature && array_key_exists($nature, OutOfBudgetRequest::NATURES)) {
            $query->where('need_type', $nature);
        }
        if ($motif && array_key_exists($motif, OutOfBudgetRequest::MOTIFS)) {
            $query->where('motif', $motif);
        }
        if ($direction) {
            $query->where('requesting_direction', $direction);
        }

        $requests = $query->paginate(25)->withQueryString();

        $counts = OutOfBudgetRequest::query()
            ->selectRaw('state, COUNT(*) as cnt')
            ->groupBy('state')
            ->pluck('cnt', 'state')
            ->all();

        return view('f03.index', compact('requests', 'counts', 'state'));
    }

    public function create(): View
    {
        return view('f03.create');
    }

    public function store(StoreOutOfBudgetRequest $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validatedWithoutAttachments();
        $confirmed = (bool) $request->input('confirmed_duplicate');

        // CT-F03-05 (non bloquant) : detection de doublon beneficiaire+nature dans les 30 derniers jours.
        if (!$confirmed && !empty($data['beneficiary_matricule'] ?? null) && !empty($data['need_type'] ?? null)) {
            $dup = OutOfBudgetRequest::query()
                ->where('beneficiary_matricule', $data['beneficiary_matricule'])
                ->where('need_type', $data['need_type'])
                ->whereNotIn('state', ['rejected'])
                ->where('created_at', '>=', now()->subDays(30))
                ->orderByDesc('created_at')
                ->first();
            if ($dup) {
                return back()
                    ->withInput()
                    ->with('duplicate_warning', [
                        'request_number' => $dup->request_number,
                        'nature'         => $dup->need_type,
                        'motif'          => $dup->motif,
                        'id'             => $dup->id,
                    ]);
            }
        }

        $attachments = [];
        foreach ($request->file('attachments', []) as $idx => $slot) {
            if (isset($slot['file'])) {
                $attachments[] = [
                    'type' => $request->input("attachments.$idx.type", 'autre'),
                    'file' => $slot['file'],
                ];
            }
        }

        $created = $this->workflow->create($data, $request->user(), $attachments);

        if ($confirmed) {
            $audit->log(
                action: 'oob.duplicate_confirmed',
                entityType: 'out_of_budget_request',
                entityId: $created->id,
                request: $request,
            );
        }

        return redirect()
            ->route('f03.show', $created)
            ->with('success', "Demande {$created->request_number} creee (etat draft).");
    }

    public function show(OutOfBudgetRequest $request): View
    {
        $request->load(['creator', 'dbcgDecider', 'dcgflDecider', 'attachments.uploader', 'replacedVehicle', 'programLines']);
        $requiresDcgfl = $this->workflow->requiresDcgflCoValidation($request);
        return view('f03.show', compact('request', 'requiresDcgfl'));
    }

    public function edit(OutOfBudgetRequest $request): View
    {
        abort_unless(in_array($request->state, ['draft', 'complement_requested'], true), 403, 'Demande non modifiable dans cet etat.');
        return view('f03.edit', compact('request'));
    }

    public function update(UpdateOutOfBudgetRequest $request, OutOfBudgetRequest $outOfBudgetRequest): RedirectResponse
    {
        $data = $request->validated();
        $newAttachments = $data['new_attachments'] ?? [];
        unset($data['new_attachments']);

        $outOfBudgetRequest->update($data);

        foreach ($request->file('new_attachments', []) as $idx => $slot) {
            if (isset($slot['file'])) {
                $this->workflow->storeAttachment(
                    $outOfBudgetRequest,
                    $request->input("new_attachments.$idx.type", 'autre'),
                    $slot['file'],
                    $request->user(),
                );
            }
        }

        return redirect()
            ->route('f03.show', $outOfBudgetRequest)
            ->with('success', 'Demande mise a jour.');
    }

    public function submit(OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->submit($request);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} soumise.");
    }

    public function cancelForm(OutOfBudgetRequest $request): View
    {
        abort_unless(
            in_array($request->state, ['draft', 'submitted', 'complement_requested'], true)
                && $request->created_by === auth()->id(),
            403,
            'Annulation impossible dans cet etat.'
        );
        return view('f03.cancel', compact('request'));
    }

    public function cancel(Request $request, OutOfBudgetRequest $outOfBudgetRequest): RedirectResponse
    {
        $data = $request->validate([
            'motif' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        try {
            $this->workflow->cancel($outOfBudgetRequest, $request->user(), $data['motif']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.index')
            ->with('success', "Demande {$outOfBudgetRequest->request_number} annulee.");
    }

    /**
     * CDC F03 "États et reporting" : export CSV du registre des besoins hors budget.
     * Colonnes : N°, nature, motif, direction, bénéficiaire, estimation, état, décision DBCG, décision DCGFL, délai traitement (j).
     * Respecte les filtres GET (state/nature/motif/direction/year).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request);
        $rows = $query->orderByDesc('created_at')->get();

        $filename = 'registre_besoins_hors_budget_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 pour Excel FR
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                'N° demande', 'Exercice', 'Nature', 'Motif', 'Direction', 'Bénéficiaire',
                'Quantité', 'Estimation unitaire', 'Montant total (FCFA)',
                'État', 'Date création', 'Date soumission',
                'Décision DBCG', 'Date décision DBCG',
                'Décision DCGFL', 'Date décision DCGFL',
                'Délai traitement (jours)',
                'Date réexamen',
            ], ';');
            foreach ($rows as $r) {
                $decisionDate = $r->dcgfl_decision_date ?? $r->dbcg_decision_date ?? null;
                $delayDays = ($r->submission_date && $decisionDate)
                    ? $r->submission_date->diffInDays($decisionDate)
                    : null;
                fputcsv($out, [
                    $r->request_number,
                    $r->created_at?->format('Y'),
                    OutOfBudgetRequest::NATURES[$r->need_type] ?? $r->need_type,
                    OutOfBudgetRequest::MOTIFS[$r->motif] ?? $r->motif,
                    $r->requesting_direction,
                    $r->beneficiary_matricule ?: ($r->beneficiary_pool ? 'Pool' : '-'),
                    $r->quantity,
                    number_format((float) $r->unit_estimate, 2, '.', ''),
                    number_format((float) $r->unit_estimate * (int) $r->quantity, 2, '.', ''),
                    $r->state,
                    $r->created_at?->format('Y-m-d'),
                    $r->submission_date?->format('Y-m-d'),
                    $r->dbcgDecider?->full_name,
                    $r->dbcg_decision_date?->format('Y-m-d'),
                    $r->dcgflDecider?->full_name,
                    $r->dcgfl_decision_date?->format('Y-m-d'),
                    $delayDays,
                    $r->reexamination_date?->format('Y-m-d'),
                ], ';');
            }
            fclose($out);
        }, $filename, $headers);
    }

    /**
     * CDC F03 "États et reporting" : cumul des montants des besoins hors budget validés
     * par exercice et par direction.
     */
    public function summary(Request $request): View
    {
        $year = $request->query('year');

        $base = OutOfBudgetRequest::query()
            ->whereIn('state', ['validated']); // CDC : "besoins validés"

        if ($year) {
            $base->whereYear('created_at', (int) $year);
        }

        $rows = (clone $base)
            ->selectRaw('YEAR(created_at) as exercise_year, requesting_direction, COUNT(*) as nb, SUM(unit_estimate * quantity) as total')
            ->groupBy('exercise_year', 'requesting_direction')
            ->orderBy('exercise_year', 'desc')
            ->orderBy('requesting_direction')
            ->get();

        $yearsList = OutOfBudgetRequest::query()
            ->selectRaw('DISTINCT YEAR(created_at) as y')
            ->orderByDesc('y')
            ->pluck('y')
            ->all();

        $totals = [
            'nb'    => $rows->sum('nb'),
            'total' => $rows->sum('total'),
        ];

        return view('f03.summary', compact('rows', 'yearsList', 'year', 'totals'));
    }

    /**
     * Applique les filtres GET communs (state/nature/motif/direction/year) sur la query F03.
     */
    protected function filteredQuery(Request $request)
    {
        $state = $request->query('state');
        $nature = $request->query('nature');
        $motif = $request->query('motif');
        $direction = $request->query('direction');
        $year = $request->query('year');

        $query = OutOfBudgetRequest::query()
            ->with(['creator', 'dbcgDecider', 'dcgflDecider']);

        if ($state && in_array($state, OutOfBudgetRequest::STATES, true)) {
            $query->where('state', $state);
        }
        if ($nature && array_key_exists($nature, OutOfBudgetRequest::NATURES)) {
            $query->where('need_type', $nature);
        }
        if ($motif && array_key_exists($motif, OutOfBudgetRequest::MOTIFS)) {
            $query->where('motif', $motif);
        }
        if ($direction) {
            $query->where('requesting_direction', $direction);
        }
        if ($year) {
            $query->whereYear('created_at', (int) $year);
        }

        return $query;
    }

    /**
     * Telechargement d'une piece jointe F03.
     * Autorise : owner de la demande, DBCG, DCGFL, admin_sodeci.
     */
    public function downloadAttachment(OutOfBudgetAttachment $attachment): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $isOwner = $attachment->request && $attachment->request->created_by === $user->id;
        $hasValidationPerm = $user->can('out_of_budget.validate_dbcg')
            || $user->can('out_of_budget.validate_dcgfl')
            || $user->hasRole('admin_sodeci');

        abort_unless($isOwner || $hasValidationPerm, 403, 'Acces non autorise a cette piece jointe.');

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404, 'Fichier introuvable.');

        return Storage::disk('local')->download(
            $attachment->file_path,
            $attachment->original_name ?: basename($attachment->file_path),
        );
    }
}
