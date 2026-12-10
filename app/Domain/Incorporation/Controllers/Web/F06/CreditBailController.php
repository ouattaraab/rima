<?php

namespace App\Domain\Incorporation\Controllers\Web\F06;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Requests\F06\UpdateCreditBailRequest;
use App\Domain\Incorporation\Services\FinancingService;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CreditBailController extends Controller
{
    public function __construct(
        protected FinancingService $service,
        protected PrmResolver $prm,
    ) {
    }

    public function edit(Financing $financing): View
    {
        abort_unless($financing->mode === 'credit_bail', 404);
        return view('f06.credit-bail', [
            'financing' => $financing->load('order', 'bank'),
            'defaultDuration' => $this->prm->creditBailStandardMonths(),
            'theoreticalEndDate' => $this->service->theoreticalEndDate($financing),
        ]);
    }

    public function update(UpdateCreditBailRequest $request, Financing $financing): RedirectResponse
    {
        abort_unless($financing->mode === 'credit_bail', 404);

        $data = $request->validated();
        if ($request->hasFile('contract')) {
            $path = $request->file('contract')
                ->store("financings/{$financing->id}/credit_bail", 'local');
            $data['contract_path'] = $path;
        }
        unset($data['contract']);

        $this->service->updateCreditBail($financing, $data);

        return back()->with('success', 'Etape credit-bail mise a jour.');
    }
}
