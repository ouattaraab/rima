<?php

namespace App\Domain\Incorporation\Controllers\Web\F06;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Requests\F06\UpdateFundsOwnRequest;
use App\Domain\Incorporation\Services\FinancingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FundsOwnController extends Controller
{
    public function __construct(protected FinancingService $service)
    {
    }

    public function edit(Financing $financing): View
    {
        abort_unless($financing->mode === 'funds_own', 404);
        return view('f06.funds-own', ['financing' => $financing->load('order')]);
    }

    public function update(UpdateFundsOwnRequest $request, Financing $financing): RedirectResponse
    {
        abort_unless($financing->mode === 'funds_own', 404);

        $data = $request->validated();
        if ($request->hasFile('pro_forma_invoice')) {
            $path = $request->file('pro_forma_invoice')
                ->store("financings/{$financing->id}/funds_own", 'local');
            $data['pro_forma_invoice_path'] = $path;
        }
        unset($data['pro_forma_invoice']);

        $this->service->updateFundsOwn($financing, $data);

        return back()->with('success', 'Etape fonds propres mise a jour.');
    }
}
