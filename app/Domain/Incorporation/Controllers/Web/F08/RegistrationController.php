<?php

namespace App\Domain\Incorporation\Controllers\Web\F08;

use App\Domain\Incorporation\Models\Registration;
use App\Domain\Incorporation\Requests\F08\StoreDefinitiveRegistrationRequest;
use App\Domain\Incorporation\Requests\F08\StoreProvisionalRegistrationRequest;
use App\Domain\Incorporation\Requests\F08\UpdateRegistrationRequest;
use App\Domain\Incorporation\Requests\F08\VerifyRegistrationRequest;
use App\Domain\Incorporation\Services\RegistrationService;
use App\Domain\Vehicle\Models\Vehicle;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private RegistrationService $service)
    {
    }

    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'all');

        $query = Registration::query()->with('vehicle');

        if ($filter === 'provisionals_active') {
            $query->where('type', 'provisional')->whereDate('validity_end', '>=', now());
        } elseif ($filter === 'provisionals_expiring') {
            // RG-F08-04
            $expiring = $this->service->expiringProvisionals();
            return view('f08.index', [
                'registrations' => $expiring,
                'filter' => $filter,
                'pendingVerifications' => $this->service->definitivesPendingVerification(),
            ]);
        } elseif ($filter === 'pending_verification') {
            $query->where('type', 'definitive')->where('verified_by_dbcg', false);
        } elseif ($filter === 'definitives') {
            $query->where('type', 'definitive');
        }

        $registrations = $query->latest()->paginate(25);

        return view('f08.index', [
            'registrations' => $registrations,
            'filter' => $filter,
            'pendingVerifications' => $this->service->definitivesPendingVerification(),
            'expiring' => $this->service->expiringProvisionals(),
        ]);
    }

    public function createProvisional(Request $request): View
    {
        $vehicleId = $request->query('vehicle_id');
        $vehicle = $vehicleId ? Vehicle::findOrFail($vehicleId) : null;

        return view('f08.create-provisional', compact('vehicle'));
    }

    public function storeProvisional(StoreProvisionalRegistrationRequest $request): RedirectResponse
    {
        $vehicle = Vehicle::findOrFail($request->validated('vehicle_id'));

        $data = $request->validated();
        if ($request->hasFile('document')) {
            $data['document_path'] = $request->file('document')->store('registrations/provisional', 'public');
        }

        try {
            $registration = $this->service->createProvisional($vehicle, $data);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['number' => $e->getMessage()])->withInput();
        }

        return redirect()->route('f08.show', $registration)
            ->with('success', 'Immatriculation provisoire créée.');
    }

    public function createDefinitive(Request $request): View
    {
        $vehicleId = $request->query('vehicle_id');
        $vehicle = $vehicleId ? Vehicle::findOrFail($vehicleId) : null;

        return view('f08.create-definitive', compact('vehicle'));
    }

    public function storeDefinitive(StoreDefinitiveRegistrationRequest $request): RedirectResponse
    {
        $vehicle = Vehicle::findOrFail($request->validated('vehicle_id'));

        $data = $request->validated();
        $data['document_path'] = $request->file('document')->store('registrations/definitive', 'public');

        try {
            $registration = $this->service->createDefinitive($vehicle, $data);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['number' => $e->getMessage()])->withInput();
        }

        $message = 'Immatriculation définitive créée.';
        if ($registration->chassis_discrepancy_flag) {
            $message .= ' Attention : divergence de châssis détectée, vérification DBCG requise.';
        }

        return redirect()->route('f08.show', $registration)->with('warning', $message);
    }

    public function show(Registration $registration): View
    {
        $registration->load('vehicle', 'verifier');

        $history = Registration::where('vehicle_id', $registration->vehicle_id)
            ->orderBy('created_at')
            ->get();

        return view('f08.show', compact('registration', 'history'));
    }

    public function edit(Registration $registration): View
    {
        return view('f08.edit', compact('registration'));
    }

    public function update(UpdateRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('document')) {
            if ($registration->document_path) {
                Storage::disk('public')->delete($registration->document_path);
            }
            $data['document_path'] = $request->file('document')->store('registrations/' . $registration->type, 'public');
        }
        $this->service->update($registration, $data);

        return redirect()->route('f08.show', $registration)->with('success', 'Mise à jour effectuée.');
    }

    public function verifyForm(Registration $registration): View
    {
        abort_unless($registration->type === 'definitive', 404);
        return view('f08.verify', compact('registration'));
    }

    public function verify(VerifyRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $this->service->verifyByDbcg($registration, $request->validated());

        return redirect()->route('f08.show', $registration)
            ->with('success', 'Vérification DBCG enregistrée.');
    }
}
