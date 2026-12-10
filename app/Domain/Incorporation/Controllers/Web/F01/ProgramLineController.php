<?php

namespace App\Domain\Incorporation\Controllers\Web\F01;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F01\StoreProgramLineRequest;
use App\Domain\Incorporation\Requests\F01\UpdateProgramLineRequest;
use App\Domain\Incorporation\Services\ProgramLineService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F01 - CRUD lignes de programme (RG-F01-03, RG-F01-04, RG-F01-11, RG-F01-12).
 *
 * Edition autorisee UNIQUEMENT si le programme est en brouillon (RG-F01-08).
 * Pour les revisions post-validation, voir ProgramRevisionController.
 */
class ProgramLineController extends Controller
{
    public function __construct(
        protected ProgramLineService $service,
    ) {
    }

    public function create(Program $program): View
    {
        abort_if(!$program->isDraft(), 403, "Ajout de ligne impossible : le programme n'est plus en brouillon (RG-F01-08). Utilisez la revision tracee.");
        return view('f01.lines.create', compact('program'));
    }

    public function store(StoreProgramLineRequest $request, Program $program): RedirectResponse
    {
        abort_if(!$program->isDraft(), 403, "Ajout de ligne impossible (RG-F01-08).");

        $line = $this->service->create($program, $request->validated());

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Ligne {$line->equipment_code} ajoutee.");
    }

    public function edit(Program $program, ProgramLine $line): View
    {
        abort_if($line->program_id !== $program->id, 404);
        abort_if(!$program->isDraft(), 403, "Edition de ligne impossible : le programme n'est plus en brouillon. Utilisez la revision tracee.");

        return view('f01.lines.edit', compact('program', 'line'));
    }

    public function update(UpdateProgramLineRequest $request, Program $program, ProgramLine $line): RedirectResponse
    {
        abort_if($line->program_id !== $program->id, 404);
        abort_if(!$program->isDraft(), 403, "Edition de ligne impossible (RG-F01-08).");

        $this->service->update($line, $request->validated());

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Ligne {$line->equipment_code} mise a jour.");
    }

    public function destroy(Program $program, ProgramLine $line): RedirectResponse
    {
        abort_if($line->program_id !== $program->id, 404);
        abort_if(!$program->isDraft(), 403, "Suppression de ligne impossible (RG-F01-08).");

        $code = $line->equipment_code;
        $this->service->delete($line);

        return redirect()
            ->route('f01.show', $program)
            ->with('success', "Ligne {$code} supprimee.");
    }
}
