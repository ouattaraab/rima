<?php

namespace App\Domain\Incorporation\Controllers\Web\F01;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incorporation\Exports\ProgramExport;
use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F01\StoreProgramRequest;
use App\Domain\Incorporation\Requests\F01\UpdateProgramRequest;
use App\Domain\Incorporation\Requests\F01\ValidateProgramRequest;
use App\Domain\Notification\Models\Notification;
use App\Domain\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * F01 - Gestion des programmes budgetaires.
 * Un seul programme par exercice (RG-F01-01). Workflow draft -> validated -> locked.
 * Revisions tracees post-validation (RG-F01-09) via ProgramRevisionController.
 */
class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        // Enveloppe recalculee a la volee a partir des lignes actives via sous-requete
        // selectRaw (le snapshot programs.consolidated_amount n'est pas rafraichi sur
        // les CRUD de lignes). Voir aussi Program::getEnveloppeTotalAttribute()
        // qui expose la meme valeur si la sous-requete n'a pas ete chargee.
        $programs = Program::query()
            ->withCount('lines')
            ->addSelect([
                'enveloppe_total' => DB::table('program_lines')
                    ->selectRaw('COALESCE(SUM(COALESCE(quantity,1) * COALESCE(unit_budget,0)), 0)')
                    ->whereColumn('program_lines.program_id', 'vehicle_programs.id')
                    ->whereNull('program_lines.deleted_at'),
            ])
            ->orderByDesc('exercise_year')
            ->paginate(20);

        return view('f01.index', compact('programs'));
    }

    public function show(Program $program): View
    {
        $program->load(['importer', 'validator', 'revisions.author']);

        $lines = $program->lines()
            ->orderBy('structure_code')
            ->orderBy('equipment_code')
            ->paginate(50, ['*'], 'lines_page');

        $summary = [
            'total_lines' => $program->lines()->count(),
            'total_envelope' => DB::table('program_lines')
                ->where('program_id', $program->id)
                ->whereNull('deleted_at')
                ->sum(DB::raw('COALESCE(quantity,1) * COALESCE(unit_budget,0)')),
            'by_nature' => $program->lines()
                ->select('nature', DB::raw('COUNT(*) as n'))
                ->groupBy('nature')
                ->pluck('n', 'nature')
                ->toArray(),
            'by_status' => $program->lines()
                ->select('status', DB::raw('COUNT(*) as n'))
                ->groupBy('status')
                ->pluck('n', 'status')
                ->toArray(),
            'pending_dcgfl' => $program->hasPendingDcgflValidations(),
        ];

        return view('f01.show', compact('program', 'lines', 'summary'));
    }

    public function create(): View
    {
        $suggestedYear = (int) date('Y');
        return view('f01.create', compact('suggestedYear'));
    }

    public function store(StoreProgramRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $program = Program::create(array_merge($data, [
            'status' => 'draft',
            'imported_by' => Auth::id(),
            'imported_at' => now(),
        ]));

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Programme {$program->exercise_year} cree. Vous pouvez maintenant importer ou ajouter les lignes.");
    }

    public function edit(Program $program): View
    {
        abort_if(!$program->isDraft(), 403, "Edition impossible : le programme n'est plus en brouillon (RG-F01-08). Utilisez la revision tracee.");
        return view('f01.edit', compact('program'));
    }

    public function update(UpdateProgramRequest $request, Program $program): RedirectResponse
    {
        abort_if(!$program->isDraft(), 403, "Edition impossible : le programme n'est plus en brouillon (RG-F01-08).");

        $program->update($request->validated());

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Programme {$program->exercise_year} mis a jour.");
    }

    public function destroy(Program $program): RedirectResponse
    {
        abort_if(!$program->isDraft(), 403, "Suppression impossible : le programme n'est plus en brouillon (RG-F01-08).");

        DB::transaction(function () use ($program) {
            // Soft delete lignes puis programme
            ProgramLine::where('program_id', $program->id)->delete();
            $program->delete();
        });

        return redirect()
            ->route('f01.index')
            ->with('success', "Programme {$program->exercise_year} supprime (logique).");
    }

    public function validateForm(Program $program): View
    {
        abort_if(!$program->isDraft(), 403, "Seul un programme en brouillon peut etre valide.");
        return view('f01.validate', compact('program'));
    }

    public function validateProgram(ValidateProgramRequest $request, Program $program): RedirectResponse
    {
        abort_if(!$program->isDraft(), 403);

        if ($program->hasPendingDcgflValidations()) {
            return back()->with('error', "Validation impossible : certaines lignes necessitent une validation DCGFL prealable (CT-F01-08).");
        }

        // CT-F01-03 (CDC p.22) : "Total consolide (PRIMA) = total du budget notifie (J@DE)"
        // Bloquant Validation : validation impossible ; affichage de l'ecart.
        // BPMN F01 : losange "Le total correspond-il au budget notifie J@DE ?"
        $envelope = (float) DB::table('program_lines')
            ->where('program_id', $program->id)
            ->whereNull('deleted_at')
            ->sum(DB::raw('COALESCE(quantity,1) * COALESCE(unit_budget,0)'));
        $notified = (float) ($program->notified_amount ?? 0);
        $tolerance = 1.0; // 1 FCFA de tolerance pour les arrondis decimaux
        if ($notified <= 0) {
            return back()->with('error', sprintf(
                'Validation impossible (CT-F01-03) : le montant notifie (J@DE) n\'est pas renseigne. Total consolide actuel : %s FCFA.',
                number_format($envelope, 0, ',', ' ')
            ));
        }
        if (abs($envelope - $notified) > $tolerance) {
            $gap = $envelope - $notified;
            return back()->with('error', sprintf(
                'Validation impossible (CT-F01-03) : total consolide %s FCFA %s budget notifie %s FCFA. Ecart : %s FCFA. Corrigez les lignes ou les montants a l\'origine de l\'ecart budgetaire avant de valider.',
                number_format($envelope, 0, ',', ' '),
                $envelope > $notified ? '>' : '<',
                number_format($notified, 0, ',', ' '),
                number_format(abs($gap), 0, ',', ' ')
            ));
        }

        $lineCount = DB::transaction(function () use ($program) {
            $program->update([
                'status' => 'validated',
                'validated_by' => Auth::id(),
                'validated_at' => now(),
            ]);
            // RG-F01-08 : les lignes draft passent en planned
            return ProgramLine::where('program_id', $program->id)
                ->where('status', 'draft')
                ->update(['status' => 'planned']);
        });

        // CT-F01-06 (CDC p.22) : "confirmation tracee" des matricules beneficiaires.
        // L'annuaire RH n'est pas disponible dans PRIMA : on trace la validation
        // comme confirmation explicite par le valideur DBCG des matricules presents.
        $this->traceMatriculeConfirmation($program);

        $this->notifyProgramValidated($program);

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Programme {$program->exercise_year} valide. {$lineCount} ligne(s) passee(s) en planned. Notifications DLA/DFC/DCGFL envoyees.");
    }

    /**
     * CT-F01-06 (CDC p.22) : "Matricule absent ou inactif dans l'annuaire RH -
     * Bloquant Import - Avertissement ; confirmation tracee".
     *
     * PRIMA ne dispose pas aujourd'hui d'un connecteur RH pour verifier le statut
     * actif/inactif d'un matricule. La validation du programme par le valideur
     * DBCG tient lieu de "confirmation" explicite : on la trace dans audit_logs
     * avec la liste des matricules concernes (lignes non-Pool). Si un connecteur
     * RH est ajoute en Phase 2+, cette confirmation deviendra une case a cocher
     * par ligne dans la vue preview et le workflow devra bloquer tant que les
     * matricules "unverified" ne sont pas confirmes.
     */
    protected function traceMatriculeConfirmation(Program $program): void
    {
        try {
            $matricules = $program->lines()
                ->whereNotNull('beneficiary_matricule')
                ->where('beneficiary_pool', false)
                ->pluck('beneficiary_matricule')
                ->unique()
                ->values()
                ->toArray();
            if (empty($matricules)) {
                return;
            }
            AuditLog::create([
                'user_id'         => Auth::id(),
                'action'          => 'program.matricule_confirmation_traced',
                'entity_type'     => Program::class,
                'entity_id'       => $program->id,
                'request_body'    => [
                    'program_id'       => $program->id,
                    'exercise_year'    => $program->exercise_year,
                    'matricules'       => $matricules,
                    'matricules_count' => count($matricules),
                    'cdc_ref'          => 'CT-F01-06',
                    'note'             => "Confirmation implicite par validation du programme ; annuaire RH non interroge.",
                ],
                'response_status' => 200,
                'source'          => 'web',
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * BPMN F01 etape 7 (CDC p.23) : notification des Gestionnaires / Validateurs
     * des directions destinataires avec la liste des codes equipement.
     *
     * Le CDC p.23 contient une CONTRADICTION INTERNE qu'on resout en elargissant :
     *  - RG-F01-10 : "Gestionnaire DLA, Gestionnaire DFC et la DL"
     *    (DL = Direction Logistique, lu litteralement) + BPMN swimlane "DLA / DFC / DL"
     *  - Tableau "Notifications et alertes" : destinataire = "DLA, DFC, DCGFL"
     *
     * Decision (arbitrage CDC) : notifier DLA + DFC + DCGFL + DL (si le role
     * existe) pour couvrir les deux lectures du CDC. Le role agent_dl/validateur_dl
     * est consomme s'il a ete seede par ailleurs ; sinon on reste sur DLA+DFC+DCGFL.
     * admin_sodeci est inclus pour la tracabilite globale.
     */
    protected function notifyProgramValidated(Program $program): void
    {
        $codes = $program->lines()
            ->whereNotNull('equipment_code')
            ->pluck('equipment_code')
            ->toArray();
        $sample = array_slice($codes, 0, 10);
        $body = "Programme {$program->exercise_year} valide. " . count($codes) . " code(s) equipement notifies.";
        if (!empty($sample)) {
            $body .= " Exemples : " . implode(', ', $sample) . (count($codes) > 10 ? ', ...' : '.');
        }

        // DLA + DFC + DCGFL + DL (si seede) + admin_sodeci
        $roles = [
            'agent_dla', 'validateur_dla',
            'agent_dfc', 'validateur_dfc',
            'agent_dcgfl', 'validateur_dcgfl',
            // RG-F01-10 litteral : "Direction Logistique". Si le role agent_dl /
            // validateur_dl a ete seede, il recoit aussi la notif. Sinon on retombe
            // sur DLA (lecture "DL" = "DLA" historique). Le try/catch per-role
            // ci-dessous rend inoffensif un role inconnu.
            'agent_dl', 'validateur_dl',
            'admin_sodeci',
        ];
        try {
            // Certains roles (validateur_dfc, validateur_dcgfl) peuvent ne pas exister
            // si le seeder correspondant n'a pas tourne : on itere role par role.
            $users = collect();
            foreach ($roles as $r) {
                try {
                    $users = $users->merge(User::role($r)->get());
                } catch (\Throwable $ignored) {
                    // role inconnu dans Spatie : on continue
                }
            }
            $users = $users->unique('id');
            foreach ($users as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'f01.program_validated',
                    'title' => "Programme {$program->exercise_year} - budget notifie",
                    'message' => $body,
                    'data' => [
                        'program_id' => $program->id,
                        'exercise_year' => $program->exercise_year,
                        'equipment_codes' => $codes,
                        'url' => url("/f01/{$program->id}"),
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Rapports consolides : nature / categorie / type de besoin / structure / trimestre + liste codes.
     */
    public function reports(Program $program): View
    {
        $program->load('lines');

        $base = DB::table('program_lines')->where('program_id', $program->id)->whereNull('deleted_at');

        $envelope = (clone $base)->sum(DB::raw('COALESCE(quantity,1) * COALESCE(unit_budget,0)'));

        $grouped = fn (string $col) => (clone $base)
            ->select($col . ' as k', DB::raw('COUNT(*) as n'), DB::raw('SUM(COALESCE(quantity,1) * COALESCE(unit_budget,0)) as env'))
            ->groupBy($col)
            ->orderByDesc('env')
            ->get();

        $reports = [
            'total_lines' => (clone $base)->count(),
            'total_envelope' => $envelope,
            'by_nature' => $grouped('nature'),
            'by_category' => $grouped('category_code'),
            'by_need_type' => $grouped('need_type'),
            'by_structure' => $grouped('structure_code'),
            'by_quarter' => $grouped('quarter'),
            'by_contract_type' => $grouped('contract_type'),
            'equipment_codes' => (clone $base)
                ->whereNotNull('equipment_code')
                ->orderBy('equipment_code')
                ->pluck('equipment_code')
                ->toArray(),
        ];

        return view('f01.reports', compact('program', 'reports'));
    }

    /**
     * Export Excel complet (CDC p.23).
     */
    public function export(Program $program): BinaryFileResponse
    {
        $filename = sprintf(
            'Programme_%s_%s_%s.xlsx',
            $program->exercise_year,
            preg_replace('/[^A-Za-z0-9_-]/', '', $program->budget_reference ?? 'noref'),
            now()->format('Ymd_His')
        );

        return Excel::download(new ProgramExport($program), $filename);
    }
}
