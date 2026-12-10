<?php

namespace App\Domain\Incorporation\Controllers\Web\F01;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F01\ReviseProgramRequest;
use App\Domain\Incorporation\Services\ProgramRevisionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F01 - Revisions tracees post-validation (RG-F01-09).
 * Pas de workflow : chaque revision s'applique avec motif obligatoire.
 */
class ProgramRevisionController extends Controller
{
    public function __construct(
        protected ProgramRevisionService $service,
    ) {
    }

    public function form(Program $program): View
    {
        abort_if(!$program->isValidated(), 403, "Revision possible uniquement sur un programme valide. Un programme en brouillon se modifie directement.");

        $lines = $program->lines()->orderBy('structure_code')->orderBy('equipment_code')->get();

        return view('f01.revise', compact('program', 'lines'));
    }

    public function apply(ReviseProgramRequest $request, Program $program): RedirectResponse
    {
        abort_if(!$program->isValidated(), 403, "Revision possible uniquement sur un programme valide.");

        $data = $request->validated();

        // Verification complementaire pour line_update / line_delete
        if (in_array($data['line_action'] ?? null, ['update', 'delete'], true)) {
            if (empty($data['line_id'])) {
                return back()->withInput()->with('error', "line_id est requis pour mettre a jour ou supprimer une ligne.");
            }
            $exists = ProgramLine::where('program_id', $program->id)
                ->where('id', $data['line_id'])
                ->exists();
            if (!$exists) {
                return back()->withInput()->with('error', "Ligne introuvable dans ce programme.");
            }
        }

        $revision = $this->service->apply($program, $data);

        $motifShort = mb_strimwidth($revision->motif, 0, 80, '...');
        $message = $revision->getAttribute('changes_applied')
            ? "Revision #{$program->revisions_count} appliquee avec succes. Motif : {$motifShort}"
            : "Revision #{$program->revisions_count} enregistree sans modification (aucun champ renseigne). Motif : {$motifShort}";

        return redirect()
            ->route('f01.show', $program)
            ->with('success', $message);
    }
}
