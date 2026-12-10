<?php
namespace App\Domain\Vehicle\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Referential\Models\Brand;
use App\Domain\Referential\Models\InsuranceCompany;
use App\Domain\Referential\Models\Structure;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehicleHistory;
use App\Domain\Vehicle\Models\VehiclePhoto;
use App\Domain\Referential\Models\VehicleModel;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Exports\VehiclesExport;
use App\Domain\Vehicle\Exports\VehiclePdfExport;
use App\Domain\Notification\Services\NotificationService;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Domain\Referential\Models\VehicleCategory;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $query = Vehicle::with('collector');
        $user = $request->user();

        if ($user->hasRole('supervisor_cidec')) {
            $agentIds = User::role('agent_cidec')->pluck('id');
            $query->whereIn('collected_by', $agentIds);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('registration_number', 'like', "%{$s}%")
                  ->orWhere('temporary_registration', 'like', "%{$s}%")
                  ->orWhere('chassis_number', 'like', "%{$s}%")
                  ->orWhere('structure_ci', 'like', "%{$s}%");
            });
        }

        // form_status: always respect selected chips (search + filters are in same form now)
        $formStatuses = $request->input('form_status', ['synchronized', 'validated']);
        if (!is_array($formStatuses)) $formStatuses = [$formStatuses];
        $formStatuses = array_filter($formStatuses);
        if (!empty($formStatuses) && !in_array('all', $formStatuses)) {
            $query->whereIn('form_status', $formStatuses);
        }
        if ($request->filled('vehicle_status')) $query->where('status', $request->vehicle_status);
        if ($request->filled('category')) $query->where('category', $request->category);
        if ($request->filled('brand')) $query->where('brand', $request->brand);
        if ($request->filled('vehicle_type')) $query->where('vehicle_type', $request->vehicle_type);
        if ($request->filled('date_from')) $query->whereDate('collected_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('collected_at', '<=', $request->date_to);
        if ($request->filled('agent')) $query->where('collected_by', $request->agent);
        if ($request->filled('structures')) {
            $structureCodes = is_array($request->structures) ? $request->structures : [$request->structures];
            $query->whereIn('structure_ci', $structureCodes);
        }

        $sort = $request->get('sort', 'collected_at');
        $direction = $request->get('direction', 'desc');
        $allowed = ['registration_number','brand','category','vehicle_type','form_status','collected_at','status','collected_by'];
        if (in_array($sort, $allowed)) $query->orderBy($sort, $direction);
        else $query->orderByDesc('collected_at');

        $vehicles = $query->paginate(20)->withQueryString();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $vehicleModels = VehicleModel::where('is_active', true)->with('brand')->orderBy('name')->get();
        $categories = \App\Domain\Referential\Models\VehicleCategory::where('is_active', true)->orderBy('name')->get();
        $vehicleTypes = \App\Domain\Referential\Models\VehicleType::where('is_active', true)->orderBy('name')->get();
        $vehicleStatuses = \App\Domain\Referential\Models\VehicleStatus::where('is_active', true)->orderBy('name')->get();
        $agents = User::role('agent_cidec')->where('is_active', true)->orderBy('last_name')->get();
        $structures = \App\Domain\Referential\Models\Structure::where('is_active', true)->orderBy('code')->get();

        return view('vehicles.index', compact('vehicles', 'brands', 'vehicleModels', 'categories', 'vehicleTypes', 'vehicleStatuses', 'agents', 'structures'));
    }

    public function show(string $id)
    {
        $vehicle = Vehicle::with(['photos', 'collector', 'validator', 'histories.user', 'drivers'])->findOrFail($id);

        // Quality Score computation (US-022)
        $qualityData = null;
        $user = request()->user();
        if (in_array($vehicle->form_status, ['synchronized', 'validated']) && $user->hasAnyRole(['supervisor_sodeci', 'admin_sodeci'])) {
            $missingFields = $vehicle->getMissingFields();

            $checks = [];
            // Mandatory fields filled
            $mandatoryOk = count(array_filter($missingFields, fn($f) => !str_starts_with($f, 'photo_'))) === 0;
            $checks[] = ['label' => 'Champs obligatoires remplis', 'ok' => $mandatoryOk];

            // Required photos present and files exist on disk
            $photosOk = !in_array('photo_front', $missingFields) && !in_array('photo_rear', $missingFields) && !in_array('photo_side', $missingFields);
            if ($photosOk) {
                foreach ($vehicle->photos as $photo) {
                    if (in_array($photo->photo_type, ['front', 'rear', 'side'])) {
                        $filePath = str_replace('/storage/', '', parse_url($photo->url, PHP_URL_PATH) ?? '');
                        if ($filePath && !Storage::disk('public')->exists($filePath)) {
                            $photosOk = false;
                            break;
                        }
                    }
                }
            }
            $checks[] = ['label' => 'Photos obligatoires presentes (face, arriere, laterale)', 'ok' => $photosOk];

            // Registration uniqueness
            $regDuplicate = $vehicle->registration_number
                ? Vehicle::where('registration_number', $vehicle->registration_number)->where('id', '!=', $vehicle->id)->exists()
                : false;
            $checks[] = ['label' => 'Immatriculation unique', 'ok' => !$regDuplicate];

            // Date coherence + positive numbers
            $dateOk = true;
            if ($vehicle->insurance_start_date && $vehicle->insurance_end_date && $vehicle->insurance_start_date > $vehicle->insurance_end_date) {
                $dateOk = false;
            }
            if ($vehicle->commissioning_date && $vehicle->commissioning_date->isFuture()) {
                $dateOk = false;
            }
            if ($vehicle->mileage !== null && $vehicle->mileage < 0) $dateOk = false;
            if ($vehicle->seats_count !== null && $vehicle->seats_count < 0) $dateOk = false;
            if ($vehicle->engine_displacement !== null && $vehicle->engine_displacement < 0) $dateOk = false;
            $checks[] = ['label' => 'Coherence des dates et donnees numeriques', 'ok' => $dateOk];

            // Insurance required for in-service vehicles
            $insuranceOk = true;
            if ($vehicle->status === 'En service' && !$vehicle->is_insured) $insuranceOk = false;
            $checks[] = ['label' => 'Assurance (obligatoire si en service)', 'ok' => $insuranceOk];

            // Financial data completeness (dates du contrat uniquement pour "Sous contrat")
            $financialFields = ['financing_mode', 'code_immo_dfc', 'code_immo_dbcg'];
            if ($vehicle->contract_type === 'Sous contrat') {
                $financialFields[] = 'contract_start_date';
                $financialFields[] = 'provision_date';
            }
            $financialFilled = 0;
            foreach ($financialFields as $ff) {
                if (!empty($vehicle->$ff)) $financialFilled++;
            }
            $financialOk = $financialFilled === count($financialFields);
            $checks[] = ['label' => 'Données financières complètes (' . $financialFilled . '/' . count($financialFields) . ')', 'ok' => $financialOk];

            $passedChecks = count(array_filter($checks, fn($c) => $c['ok']));
            $totalChecks = count($checks);
            $qualityPct = $totalChecks > 0 ? round(($passedChecks / $totalChecks) * 100) : 0;

            $qualityData = [
                'checks' => $checks,
                'missingFields' => $missingFields,
                'qualityPct' => $qualityPct,
            ];
        }

        // Resolve structure_ci code to display label
        $structureLabel = null;
        if ($vehicle->structure_ci) {
            $struct = Structure::where('code', $vehicle->structure_ci)->first();
            $structureLabel = $struct ? $struct->display_label : $vehicle->structure_ci;
        }

        // Resolve direction codes for drivers to display labels
        $structureLookup = Structure::where('is_active', true)
            ->get()
            ->keyBy('code')
            ->map(fn ($s) => $s->display_label)
            ->toArray();

        $driversWithLabels = $vehicle->drivers->map(function ($driver) use ($structureLookup) {
            $driver->direction_label = $structureLookup[$driver->direction] ?? $driver->direction;
            return $driver;
        });

        // Legacy fallback for user_direction (backward compat)
        $userDirectionLabel = null;
        if ($vehicle->user_direction) {
            $userDirectionLabel = $structureLookup[$vehicle->user_direction] ?? $vehicle->user_direction;
        }

        // Pre-charger les beneficiaires pour la vue
        $vehicle->load('beneficiaries');

        return view('vehicles.show', compact('vehicle', 'qualityData', 'structureLabel', 'userDirectionLabel', 'driversWithLabels', 'structureLookup'));
    }

    public function validateVehicle(Request $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        if ($vehicle->form_status !== 'synchronized') {
            return back()->with('error', 'Seules les fiches synchronisees peuvent etre validees.');
        }

        $vehicle->update([
            'form_status' => 'validated',
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
            'revision' => $vehicle->revision + 1,
        ]);

        VehicleHistory::create([
            'vehicle_id' => $vehicle->id,
            'action' => 'validated',
            'changed_by' => $request->user()->id,
            'comment' => $request->input('comment'),
        ]);

        // Notify the collecting agent
        (new NotificationService())->notifyValidation($vehicle);

        return back()->with('success', 'Fiche vehicule validee avec succes.');
    }

    public function reject(Request $request, string $id)
    {
        $request->validate([
            'rejection_reason' => 'required|in:photo_issue,registration_error,data_inconsistency,missing_information,other',
            'rejection_comment' => 'required|string|min:20|max:1000',
        ], [
            'rejection_comment.required' => 'Le commentaire est obligatoire.',
            'rejection_comment.min' => 'Le commentaire doit contenir au moins 20 caracteres.',
        ]);

        $vehicle = Vehicle::findOrFail($id);
        if ($vehicle->form_status !== 'synchronized') {
            return back()->with('error', 'Seules les fiches synchronisees peuvent etre rejetees.');
        }

        $vehicle->update([
            'form_status' => 'rejected',
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
            'rejection_reason' => $request->rejection_reason,
            'rejection_comment' => $request->rejection_comment,
            'revision' => $vehicle->revision + 1,
        ]);

        VehicleHistory::create([
            'vehicle_id' => $vehicle->id,
            'action' => 'rejected',
            'changed_by' => $request->user()->id,
            'comment' => "Motif: {$request->rejection_reason}. {$request->rejection_comment}",
        ]);

        // Notify the collecting agent
        (new NotificationService())->notifyRejection($vehicle, $request->rejection_reason, $request->rejection_comment);

        return back()->with('success', 'Fiche vehicule rejetee.');
    }

    public function financial(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $user = request()->user();

        // Role-based section visibility
        $showDbcgSection = $user->hasPermissionTo('financial.update_dbcg');
        $showDfcSection  = $user->hasPermissionTo('financial.update_dfc');

        // Load banks for DFC leasing select
        $banks = \App\Domain\Referential\Models\Bank::where('is_active', true)->orderBy('name')->get();

        return view('vehicles.financial', compact('vehicle', 'showDbcgSection', 'showDfcSection', 'banks'));
    }

    public function updateFinancial(Request $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $user = $request->user();
        $isSousContrat = $vehicle->contract_type === 'Sous contrat';

        // ── Build rules & allowed fields based on role ──
        $rules = [];
        $messages = [];
        $allowedFields = [];

        // DFC fields (financing_mode, leasing info, code_immo_dfc)
        if ($user->hasPermissionTo('financial.update_dfc')) {
            $rules['code_immo_dfc'] = ['nullable', 'string', 'size:7', 'regex:/^[0-9]{7}$/'];
            $messages['code_immo_dfc.size'] = 'Le code IMMO DFC doit contenir exactement 7 chiffres.';
            $messages['code_immo_dfc.regex'] = 'Le code IMMO DFC doit contenir uniquement des chiffres.';
            $allowedFields[] = 'code_immo_dfc';
            $rules['financing_mode'] = 'required|in:Leasing,Direct';
            $rules['bank_name'] = 'nullable|string|max:50|required_if:financing_mode,Leasing';
            $rules['contract_number'] = 'nullable|string|max:50|required_if:financing_mode,Leasing';
            $rules['withdrawal_start_date'] = 'nullable|date|required_if:financing_mode,Leasing';
            $rules['withdrawal_end_date'] = 'nullable|date|after_or_equal:withdrawal_start_date|required_if:financing_mode,Leasing';
            $rules['withdrawal_amount'] = 'nullable|numeric|min:0';
            $rules['withdrawal_duration_months'] = 'nullable|integer|in:12,24,36,48,60';

            $messages['financing_mode.required'] = 'Le mode de financement est obligatoire.';
            $messages['financing_mode.in'] = 'Le mode de financement doit etre Leasing ou Direct.';
            $messages['bank_name.required_if'] = 'Le nom de la banque est obligatoire pour le leasing.';
            $messages['bank_name.max'] = 'Le nom de la banque ne doit pas depasser 50 caracteres.';
            $messages['contract_number.required_if'] = 'Le numero de contrat est obligatoire pour le leasing.';
            $messages['contract_number.max'] = 'Le numero de contrat ne doit pas depasser 50 caracteres.';
            $messages['withdrawal_start_date.required_if'] = 'La date de debut de prelevement est obligatoire pour le leasing.';
            $messages['withdrawal_end_date.required_if'] = 'La date de fin de prelevement est obligatoire pour le leasing.';
            $messages['withdrawal_end_date.after_or_equal'] = 'La date de fin de prelevement doit etre posterieure ou egale a la date de debut.';
            $messages['withdrawal_amount.numeric'] = 'Le montant du prelevement doit etre un nombre.';
            $messages['withdrawal_duration_months.in'] = 'La duree du prelevement doit etre 12, 24, 36, 48 ou 60 mois.';

            array_push($allowedFields, 'financing_mode', 'bank_name', 'contract_number', 'withdrawal_start_date', 'withdrawal_end_date', 'withdrawal_amount', 'withdrawal_duration_months');
        }

        // DBCG fields (code_equipement, code_immo_dbcg, contract dates)
        if ($user->hasPermissionTo('financial.update_dbcg')) {
            $rules['code_immo_dbcg'] = ['nullable', 'string', 'max:13', 'regex:/^[A-Za-z0-9\-]{1,13}$/'];
            $messages['code_immo_dbcg.max'] = 'Le code IMMO DBCG ne doit pas depasser 13 caracteres.';
            $messages['code_immo_dbcg.regex'] = 'Le code IMMO DBCG doit contenir uniquement des lettres, chiffres et tirets (max 13).';
            $rules['code_equipement'] = ['nullable', 'string', 'max:8', 'regex:/^[A-Za-z0-9]{1,8}$/'];
            $rules['contract_start_date'] = 'nullable|date';
            $rules['provision_date'] = $isSousContrat ? 'required|date' : 'nullable|date';

            $messages['code_equipement.max'] = 'Le code equipement ne doit pas depasser 8 caracteres.';
            $messages['code_equipement.regex'] = 'Le code equipement doit contenir uniquement des lettres et chiffres.';
            $messages['provision_date.required'] = 'La date de mise a disposition est obligatoire.';
            $messages['provision_date.date'] = 'La date de mise a disposition doit etre une date valide.';
            $messages['contract_start_date.date'] = 'La date de debut de contrat doit etre une date valide.';

            array_push($allowedFields, 'code_immo_dbcg', 'code_equipement', 'contract_start_date', 'provision_date');
        }

        $request->validate($rules, $messages);

        // ── Capture old values & build update data (only allowed fields) ──
        $oldValues = $vehicle->only($allowedFields);
        $data = $request->only($allowedFields);

        // DFC: Clear leasing fields when mode is Direct
        if (in_array('financing_mode', $allowedFields) && ($request->financing_mode ?? null) === 'Direct') {
            $data['bank_name'] = null;
            $data['contract_number'] = null;
            $data['withdrawal_start_date'] = null;
            $data['withdrawal_end_date'] = null;
            $data['withdrawal_amount'] = null;
            $data['withdrawal_duration_months'] = null;
        }

        // DBCG: Clear contract dates if vehicle is not "Sous contrat"
        if (in_array('contract_start_date', $allowedFields) && !$isSousContrat) {
            $data['contract_start_date'] = null;
            $data['provision_date'] = null;
        }

        $vehicle->update($data);
        $vehicle->increment('revision');

        // Audit trail with role info
        $roleLabel = $user->role_label ?? $user->role;
        VehicleHistory::create([
            'vehicle_id' => $vehicle->id,
            'action' => 'updated',
            'changed_by' => $user->id,
            'old_values' => $oldValues,
            'new_values' => $data,
            'comment' => "Mise a jour des donnees financieres ({$roleLabel})",
        ]);

        return redirect()->route('vehicles.show', $vehicle->id)->with('success', 'Donnees financieres mises a jour.');
    }

    public function export(Request $request)
    {
        $filters = $request->only(['form_status', 'brand', 'vehicle_type', 'category', 'vehicle_status', 'date_from', 'date_to', 'structures']);
        $filename = 'PRIMA_EXPORT_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new VehiclesExport($filters), $filename);
    }

    public function motosTemplate()
    {
        return Excel::download(new \App\Domain\Vehicle\Exports\MotosTemplateExport(), 'PRIMA_TEMPLATE_MOTOS.xlsx');
    }

    public function autosTemplate()
    {
        return Excel::download(new \App\Domain\Vehicle\Exports\AutosTemplateExport(), 'PRIMA_TEMPLATE_AUTOS.xlsx');
    }

    public function importAutos(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new \App\Domain\Vehicle\Imports\AutosImport(auth()->id());

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Auto import failed', ['error' => $e->getMessage()]);

            return redirect()->route('vehicles.index')
                ->with('error', "Erreur lors de l'import: " . Str::limit($e->getMessage(), 200));
        }

        $message = "{$import->imported} auto(s) importee(s).";

        if (!empty($import->duplicates)) {
            $message .= " {$import->skipped} doublon(s) rejete(s): " . implode(' | ', array_slice($import->duplicates, 0, 10));
        }

        if (!empty($import->errors)) {
            $message .= ' ' . count($import->errors) . ' erreur(s): ' . implode(' | ', array_slice($import->errors, 0, 5));
        }

        \App\Domain\Audit\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'import_autos',
            'entity_type' => 'Vehicle',
            'entity_id' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'web',
            'request_body' => [
                'filename' => $request->file('file')->getClientOriginalName(),
                'imported' => $import->imported,
                'duplicates_rejected' => $import->skipped,
                'errors_count' => count($import->errors),
                'duplicate_details' => array_slice($import->duplicates, 0, 50),
                'error_details' => array_slice($import->errors, 0, 20),
            ],
            'response_status' => 200,
        ]);

        return redirect()->route('vehicles.index')->with('success', $message);
    }

    public function importMotos(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new \App\Domain\Vehicle\Imports\MotosImport(auth()->id());

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Moto import failed', ['error' => $e->getMessage()]);

            return redirect()->route('vehicles.index')
                ->with('error', "Erreur lors de l'import: " . Str::limit($e->getMessage(), 200));
        }

        $message = "{$import->imported} moto(s) importee(s).";

        if (!empty($import->duplicates)) {
            $message .= " {$import->skipped} doublon(s) rejete(s): " . implode(' | ', array_slice($import->duplicates, 0, 10));
        }

        if (!empty($import->errors)) {
            $message .= ' ' . count($import->errors) . ' erreur(s): ' . implode(' | ', array_slice($import->errors, 0, 5));
        }

        // Audit log for import traceability
        \App\Domain\Audit\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'import_motos',
            'entity_type' => 'Vehicle',
            'entity_id' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'web',
            'request_body' => [
                'filename' => $request->file('file')->getClientOriginalName(),
                'imported' => $import->imported,
                'duplicates_rejected' => $import->skipped,
                'errors' => count($import->errors),
                'duplicate_details' => array_slice($import->duplicates, 0, 50),
                'error_details' => array_slice($import->errors, 0, 20),
            ],
            'response_status' => 200,
        ]);

        return redirect()->route('vehicles.index')
            ->with('success', $message);
    }

    /**
     * Download Excel template for DFC data import.
     */
    public function dfcTemplate()
    {
        return Excel::download(new \App\Domain\Vehicle\Exports\DfcTemplateExport(), 'PRIMA_TEMPLATE_DFC.xlsx');
    }

    /**
     * Import DFC data from Excel (updates existing vehicles matched by registration_number).
     */
    public function importDfc(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new \App\Domain\Vehicle\Imports\DfcImport(auth()->id());

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('DFC import failed', ['error' => $e->getMessage()]);
            return redirect()->route('vehicles.index')
                ->with('error', "Erreur lors de l'import DFC: " . Str::limit($e->getMessage(), 200));
        }

        $message = "{$import->updated} véhicule(s) mis à jour (DFC).";

        if (!empty($import->notFound)) {
            $nf = count($import->notFound);
            $message .= " {$nf} immatriculation(s) non trouvée(s): " . implode(', ', array_slice($import->notFound, 0, 10));
        }

        if (!empty($import->errors)) {
            $message .= ' ' . count($import->errors) . ' erreur(s): ' . implode(' | ', array_slice($import->errors, 0, 5));
        }

        \App\Domain\Audit\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'import_dfc',
            'entity_type' => 'Vehicle',
            'entity_id' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'web',
            'request_body' => [
                'filename' => $request->file('file')->getClientOriginalName(),
                'updated' => $import->updated,
                'not_found_count' => count($import->notFound),
                'not_found_details' => array_slice($import->notFound, 0, 50),
                'errors_count' => count($import->errors),
                'error_details' => array_slice($import->errors, 0, 20),
            ],
            'response_status' => 200,
        ]);

        return redirect()->route('vehicles.index')->with('success', $message);
    }

    /**
     * Download Excel template for DBCG data import.
     */
    public function dbcgTemplate()
    {
        return Excel::download(new \App\Domain\Vehicle\Exports\DbcgTemplateExport(), 'PRIMA_TEMPLATE_DBCG.xlsx');
    }

    /**
     * Import DBCG data from Excel (updates existing vehicles matched by registration_number).
     */
    public function importDbcg(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new \App\Domain\Vehicle\Imports\DbcgImport(auth()->id());

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('DBCG import failed', ['error' => $e->getMessage()]);
            return redirect()->route('vehicles.index')
                ->with('error', "Erreur lors de l'import DBCG: " . Str::limit($e->getMessage(), 200));
        }

        $message = "{$import->updated} véhicule(s) mis à jour (DBCG).";

        if (!empty($import->notFound)) {
            $nf = count($import->notFound);
            $message .= " {$nf} immatriculation(s) non trouvée(s): " . implode(', ', array_slice($import->notFound, 0, 10));
        }

        if (!empty($import->errors)) {
            $message .= ' ' . count($import->errors) . ' erreur(s): ' . implode(' | ', array_slice($import->errors, 0, 5));
        }

        \App\Domain\Audit\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'import_dbcg',
            'entity_type' => 'Vehicle',
            'entity_id' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'web',
            'request_body' => [
                'filename' => $request->file('file')->getClientOriginalName(),
                'updated' => $import->updated,
                'not_found_count' => count($import->notFound),
                'not_found_details' => array_slice($import->notFound, 0, 50),
                'errors_count' => count($import->errors),
                'error_details' => array_slice($import->errors, 0, 20),
            ],
            'response_status' => 200,
        ]);

        return redirect()->route('vehicles.index')->with('success', $message);
    }

    /**
     * Soft delete d'un vehicule (Demande #12).
     * Reserve aux admin_sodeci. Action tracee dans audit_logs.
     */
    public function destroy(Request $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $request->validate([
            'delete_reason' => 'required|string|min:5|max:500',
        ], [
            'delete_reason.required' => 'Le motif de suppression est obligatoire.',
            'delete_reason.min' => 'Le motif doit contenir au moins 5 caracteres.',
        ]);

        // Sauvegarde des infos cles dans l'audit log AVANT suppression
        \App\Domain\Audit\Models\AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'vehicle_soft_deleted',
            'entity_type' => 'Vehicle',
            'entity_id' => $vehicle->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'web',
            'request_body' => [
                'reason' => $request->input('delete_reason'),
                'registration_number' => $vehicle->registration_number,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'vehicle_type' => $vehicle->vehicle_type,
                'category' => $vehicle->category,
                'collected_at' => (string) $vehicle->collected_at,
            ],
            'response_status' => 200,
        ]);

        // Historique vehicle aussi
        VehicleHistory::create([
            'vehicle_id' => $vehicle->id,
            'action' => 'soft_deleted',
            'changed_by' => $request->user()->id,
            'old_values' => ['deleted_at' => null],
            'new_values' => ['deleted_at' => now()->toIso8601String()],
            'comment' => 'Suppression logique: ' . $request->input('delete_reason'),
        ]);

        $vehicle->delete(); // soft delete (deleted_at = now)

        return redirect()->route('vehicles.index')
            ->with('success', "Vehicule {$vehicle->registration_number} supprime logiquement. Les donnees restent en base et peuvent etre restaurees par un administrateur.");
    }

    /**
     * Export a single vehicle as PDF (CDC Chapter 8 - Export PDF).
     */
    public function downloadPdf(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        return VehiclePdfExport::generate($vehicle);
    }

    /**
     * Export filtered vehicle list as PDF (CDC Chapter 8 - Export PDF).
     */
    public function exportPdf(Request $request)
    {
        $query = Vehicle::with('collector');

        if ($request->filled('form_status')) {
            $statuses = (array) $request->form_status;
            $statuses = array_filter($statuses);
            if (!empty($statuses) && !in_array('all', $statuses)) {
                $query->whereIn('form_status', $statuses);
            }
        }
        if ($request->filled('vehicle_type')) $query->where('vehicle_type', $request->vehicle_type);
        if ($request->filled('brand')) $query->where('brand', $request->brand);
        if ($request->filled('category')) $query->where('category', $request->category);
        if ($request->filled('date_from')) $query->whereDate('collected_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('collected_at', '<=', $request->date_to);
        if ($request->filled('structures')) {
            $codes = is_array($request->structures) ? $request->structures : [$request->structures];
            $query->whereIn('structure_ci', $codes);
        }

        $vehicles = $query->orderByDesc('collected_at')->get();
        $filters = $request->only(['form_status', 'vehicle_type', 'brand', 'category', 'date_from', 'date_to', 'structures']);

        return VehiclePdfExport::generateList($vehicles, $filters);
    }

    public function edit(string $id)
    {
        $vehicle = Vehicle::with(['drivers', 'beneficiaries', 'photos'])->findOrFail($id);
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $vehicleModels = VehicleModel::with('brand')->where('is_active', true)->orderBy('name')->get();
        $categories = VehicleCategory::where('is_active', true)->orderBy('name')->get();
        $structures = Structure::where('is_active', true)->orderBy('code')->get();
        $insuranceCompanies = InsuranceCompany::where('is_active', true)->orderBy('name')->get();

        return view('vehicles.edit', compact(
            'vehicle', 'brands', 'vehicleModels', 'categories', 'structures', 'insuranceCompanies'
        ));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'modification_reason' => 'required|string|min:5|max:500',
            'vehicle_type' => 'nullable|string|in:Auto,Moto',
            'category' => ['nullable', 'string', Rule::in(VehicleCategory::where('is_active', true)->pluck('name')->toArray())],
            'brand' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'version' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:30|in:Blanc,Noir,Gris,Bleu,Rouge,Vert,Jaune,Beige,Marron,Autre',
            'commissioning_date' => 'nullable|date|before_or_equal:today',
            'contract_type' => 'nullable|string|in:Sous contrat,Flotte',
            'registration_number' => 'nullable|string|max:10|regex:/^[A-Z0-9\s\-]+$/i',
            'temporary_registration' => 'nullable|string|max:25|regex:/^[A-Z0-9\s\-]+$/i',
            'chassis_number' => 'nullable|string|max:30|regex:/^[A-Z0-9]+$/i',
            'chassis_readable' => 'nullable|boolean',
            'fuel_type' => 'nullable|string|in:Essence,Gasoil,Hybride,Electrique',
            'transmission' => 'nullable|string|in:Automatique,Manuelle',
            'engine_displacement' => 'nullable|integer|min:50|max:99999',
            'seats_count' => ['nullable', 'integer', 'min:1', 'max:' . ($request->input('vehicle_type') === 'Moto' ? 2 : ($request->input('category') === 'Camion' ? 10 : 7))],
            'load_capacity' => 'nullable|integer|min:1|max:99999',
            'mileage' => 'nullable|integer|min:1|max:9999999',
            'status' => 'nullable|string|in:En service,En reparation,En sortie,Sorti,Annule',
            'structure_ci' => 'nullable|string|max:50',
            'has_roll_bars' => 'nullable|boolean',
            'special_equipment' => 'nullable|string|max:100',
            'technical_inspection_date' => 'nullable|date|before_or_equal:today',
            'is_insured' => 'nullable|boolean',
            'insurance_company' => 'nullable|string|max:50',
            'policy_number' => 'nullable|string|max:30',
            'insurance_start_date' => 'nullable|date',
            'insurance_end_date' => 'nullable|date|after:insurance_start_date',
            // Multi-driver validation
            'drivers' => 'nullable|array|min:1',
            'drivers.*.direction' => 'nullable|string|max:100',
            'drivers.*.matricule' => 'nullable|string|max:10',
            'drivers.*.driver_license' => 'nullable|string|max:50',
            'drivers.*.is_primary' => 'sometimes|boolean',
            // Beneficiaires (memes regles que conducteurs)
            'beneficiaries' => 'nullable|array',
            'beneficiaries.*.direction' => 'nullable|string|max:100',
            'beneficiaries.*.matricule' => 'nullable|string|max:10',
            'beneficiaries.*.driver_license' => 'nullable|string|max:50',
            'beneficiaries.*.is_primary' => 'sometimes|boolean',
            // Photos upload
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'driver_license_photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'modification_reason.required' => 'Le motif de modification est obligatoire.',
            'modification_reason.min' => 'Le motif doit contenir au moins 5 caracteres.',
            'commissioning_date.before_or_equal' => 'La date de mise en circulation ne peut pas etre dans le futur.',
            'technical_inspection_date.before_or_equal' => 'La date de controle technique ne peut pas etre dans le futur.',
            'seats_count.min' => 'Le nombre de places doit etre superieur a 0.',
            'mileage.min' => 'Le kilometrage doit etre strictement positif.',
            'load_capacity.min' => 'La charge utile doit etre superieure a 0.',
            'insurance_end_date.after' => 'La date de fin d\'assurance doit etre posterieure a la date de debut.',
            'drivers.*.matricule.size' => 'Le matricule du conducteur doit comporter exactement 7 caracteres.',
            'drivers.*.matricule.regex' => 'Le matricule du conducteur doit etre compose uniquement de caracteres alphanumeriques.',
            'drivers.*.direction.required' => 'La direction est obligatoire pour chaque conducteur.',
            'drivers.*.driver_license.required' => 'Le permis est obligatoire pour chaque conducteur.',
            'engine_displacement.min' => 'La cylindree doit etre au moins 50 cm3.',
            'registration_number.regex' => 'L\'immatriculation ne doit contenir que des lettres, chiffres, espaces et tirets.',
            'chassis_number.regex' => 'Le numero de chassis ne doit contenir que des lettres et chiffres.',
        ]);

        $vehicle = Vehicle::findOrFail($id);

        // Note: Business rules (CDC) ne bloquent plus l'update.
        // L'update est flexible — on modifie ce qu'on veut.

        $editableFields = [
            'vehicle_type', 'category', 'brand', 'model', 'version', 'color',
            'commissioning_date', 'contract_type',
            'registration_number', 'temporary_registration', 'chassis_number', 'chassis_readable',
            'fuel_type', 'transmission', 'engine_displacement', 'seats_count',
            'load_capacity', 'mileage', 'status', 'structure_ci',
            'has_roll_bars', 'special_equipment', 'technical_inspection_date',
            'is_insured', 'insurance_company', 'policy_number',
            'insurance_start_date', 'insurance_end_date',
        ];

        $oldValues = $vehicle->only($editableFields);
        $newData = $request->only($editableFields);

        // Les motos ne font pas de controle technique
        $finalVehicleType = $newData['vehicle_type'] ?? $vehicle->vehicle_type;
        if ($finalVehicleType === 'Moto') {
            $newData['technical_inspection_date'] = null;
        }

        $vehicle->update($newData);
        $vehicle->increment('revision');

        // Handle photo uploads
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photoType => $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store("vehicles/{$vehicle->id}", 'public');
                    $imageSize = @getimagesize($file->getRealPath());

                    VehiclePhoto::create([
                        'vehicle_id' => $vehicle->id,
                        'photo_type' => $photoType,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'size_bytes' => $file->getSize(),
                        'width' => $imageSize[0] ?? null,
                        'height' => $imageSize[1] ?? null,
                        'comment' => 'Upload via back-office',
                    ]);
                }
            }
        }

        // Handle driver license photos
        if ($request->hasFile('driver_license_photos')) {
            foreach ($request->file('driver_license_photos') as $driverIndex => $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store("vehicles/{$vehicle->id}/licenses", 'public');
                    $imageSize = @getimagesize($file->getRealPath());

                    VehiclePhoto::create([
                        'vehicle_id' => $vehicle->id,
                        'photo_type' => 'driver_license',
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'size_bytes' => $file->getSize(),
                        'width' => $imageSize[0] ?? null,
                        'height' => $imageSize[1] ?? null,
                        'comment' => 'Permis conducteur #' . ($driverIndex + 1),
                    ]);
                }
            }
        }

        // Sync drivers (delete + re-insert) — skip les drivers sans matricule, default direction = ''
        if ($request->has('drivers')) {
            $vehicle->drivers()->delete();
            $driversInput = $request->input('drivers', []);
            $hasPrimary = collect($driversInput)->contains(fn ($d) => !empty($d['is_primary']));

            $i = 0;
            foreach ($driversInput as $driverData) {
                if (empty($driverData['matricule'])) continue;
                \App\Domain\Vehicle\Models\VehicleDriver::create([
                    'vehicle_id' => $vehicle->id,
                    'direction' => $driverData['direction'] ?? '',
                    'matricule' => strtoupper($driverData['matricule']),
                    'driver_license' => $driverData['driver_license'] ?? '',
                    'is_primary' => !empty($driverData['is_primary']) || (!$hasPrimary && $i === 0),
                    'position' => $i,
                ]);
                $i++;
            }

            // Also update legacy fields from primary driver for backward compat
            $primary = $vehicle->drivers()->where('is_primary', true)->first();
            if ($primary) {
                $vehicle->update([
                    'user_direction' => $primary->direction,
                    'user_matricule' => $primary->matricule,
                    'user_driver_license' => $primary->driver_license,
                ]);
            }
        }

        // Sync beneficiaire (un seul par vehicule - Demande #10 bis)
        if ($request->has('beneficiaries')) {
            $vehicle->beneficiaries()->delete();
            $beneficiariesInput = $request->input('beneficiaries', []);
            // On ne garde que le premier non vide
            foreach ($beneficiariesInput as $benData) {
                if (empty($benData['matricule'])) continue;
                \App\Domain\Vehicle\Models\VehicleBeneficiary::create([
                    'vehicle_id' => $vehicle->id,
                    'direction' => $benData['direction'] ?? '',
                    'matricule' => strtoupper($benData['matricule']),
                    'driver_license' => $benData['driver_license'] ?? '',
                    'is_primary' => true,
                    'position' => 0,
                ]);
                break; // un seul beneficiaire
            }
        }

        VehicleHistory::create([
            'vehicle_id' => $vehicle->id,
            'action' => 'updated',
            'changed_by' => $request->user()->id,
            'old_values' => $oldValues,
            'new_values' => $newData,
            'comment' => 'Modification admin: ' . $request->modification_reason,
        ]);

        return redirect()->route('vehicles.show', $vehicle->id)->with('success', 'Fiche vehicule modifiee avec succes.');
    }
}
