<?php

namespace App\Domain\Incorporation\Controllers\Web\F03;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Requests\F03\ComplementDcgflRequest;
use App\Domain\Incorporation\Requests\F03\DbcgDecisionRequest;
use App\Domain\Incorporation\Requests\F03\DcgflDecisionRequest;
use App\Domain\Incorporation\Requests\F03\RejectDcgflRequest;
use App\Domain\Incorporation\Requests\F03\RejectOutOfBudgetRequest;
use App\Domain\Incorporation\Requests\F03\ReportDcgflRequest;
use App\Domain\Incorporation\Requests\F03\ReportOutOfBudgetRequest;
use App\Domain\Incorporation\Requests\F03\RequestComplementRequest;
use App\Domain\Incorporation\Services\OutOfBudgetWorkflowService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OutOfBudgetValidationController extends Controller
{
    public function __construct(protected OutOfBudgetWorkflowService $workflow)
    {
    }

    // -------- Etape 1 : Validateur DBCG --------

    public function validateDbcgForm(OutOfBudgetRequest $request): View
    {
        abort_unless($request->state === 'submitted', 403, 'Validation DBCG impossible dans cet etat.');
        $requiresDcgfl = true; // CDC RG-F03-04 : DCGFL inconditionnel apres DBCG.
        return view('f03.validate-dbcg', compact('request', 'requiresDcgfl'));
    }

    public function validateDbcg(DbcgDecisionRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->validateByDbcg($request, $validated->user(), $validated->validated()['motif']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} validee par DBCG. Transmise au DCGFL pour decision.");
    }

    public function rejectForm(OutOfBudgetRequest $request): View
    {
        abort_unless($request->state === 'submitted', 403, 'Rejet impossible dans cet etat.');
        return view('f03.reject', compact('request'));
    }

    public function reject(RejectOutOfBudgetRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->reject($request, $validated->user(), $validated->validated()['motif']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} rejetee.");
    }

    public function requestComplementForm(OutOfBudgetRequest $request): View
    {
        abort_unless($request->state === 'submitted', 403, 'Demande de complement impossible dans cet etat.');
        return view('f03.complement', compact('request'));
    }

    public function requestComplement(RequestComplementRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->requestComplement($request, $validated->user(), $validated->validated()['notes']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Complement demande au createur.");
    }

    public function reportForm(OutOfBudgetRequest $request): View
    {
        abort_unless($request->state === 'submitted', 403, 'Report impossible dans cet etat.');
        return view('f03.report', compact('request'));
    }

    public function report(ReportOutOfBudgetRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $data = $validated->validated();
            $this->workflow->report($request, $validated->user(), $data['motif'], $data['reexamination_date']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} reportee au {$request->reexamination_date->format('d/m/Y')}.");
    }

    // -------- Etape 2 : Validateur DCGFL (4 decisions BPMN) --------

    public function validateDcgflForm(OutOfBudgetRequest $request): View
    {
        abort_unless(
            $request->state === 'validated'
            && $request->dbcg_decision_date !== null
            && $request->dcgfl_decision_date === null,
            403,
            'Co-validation DCGFL non applicable.'
        );
        return view('f03.validate-dcgfl', compact('request'));
    }

    public function validateDcgfl(DcgflDecisionRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->validateByDcgfl($request, $validated->user(), $validated->validated()['motif']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} co-validee par DCGFL.");
    }

    public function rejectDcgflForm(OutOfBudgetRequest $request): View
    {
        abort_unless(
            $request->state === 'validated'
            && $request->dbcg_decision_date !== null
            && $request->dcgfl_decision_date === null,
            403,
            'Rejet DCGFL non applicable.'
        );
        return view('f03.reject-dcgfl', compact('request'));
    }

    public function rejectDcgfl(RejectDcgflRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->rejectByDcgfl($request, $validated->user(), $validated->validated()['motif']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} rejetee par DCGFL.");
    }

    public function reportDcgflForm(OutOfBudgetRequest $request): View
    {
        abort_unless(
            $request->state === 'validated'
            && $request->dbcg_decision_date !== null
            && $request->dcgfl_decision_date === null,
            403,
            'Report DCGFL non applicable.'
        );
        return view('f03.report-dcgfl', compact('request'));
    }

    public function reportDcgfl(ReportDcgflRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $data = $validated->validated();
            $this->workflow->reportByDcgfl($request, $validated->user(), $data['motif'], $data['reexamination_date']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Demande {$request->request_number} reportee par DCGFL au {$request->refresh()->reexamination_date->format('d/m/Y')}.");
    }

    public function complementDcgflForm(OutOfBudgetRequest $request): View
    {
        abort_unless(
            $request->state === 'validated'
            && $request->dbcg_decision_date !== null
            && $request->dcgfl_decision_date === null,
            403,
            'Demande de complement DCGFL non applicable.'
        );
        return view('f03.complement-dcgfl', compact('request'));
    }

    public function complementDcgfl(ComplementDcgflRequest $validated, OutOfBudgetRequest $request): RedirectResponse
    {
        try {
            $this->workflow->requestComplementByDcgfl($request, $validated->user(), $validated->validated()['notes']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['state' => $e->getMessage()]);
        }
        return redirect()
            ->route('f03.show', $request)
            ->with('success', "Complement demande par DCGFL au gestionnaire.");
    }
}
