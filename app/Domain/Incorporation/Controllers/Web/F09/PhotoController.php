<?php

namespace App\Domain\Incorporation\Controllers\Web\F09;

use App\Domain\Incorporation\Requests\F09\BatchUploadPhotosRequest;
use App\Domain\Incorporation\Requests\F09\UploadPhotoRequest;
use App\Domain\Incorporation\Services\PhotoService;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehiclePhoto;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F09 - Dossier photographique progressif.
 * MVP1 : seule l'etape 'reception' est geree (RG-F09-01).
 */
class PhotoController extends Controller
{
    public function __construct(private PhotoService $service)
    {
    }

    /**
     * Galerie des photos d'un vehicule, groupees par etape.
     */
    public function index(Vehicle $vehicle, Request $request): View
    {
        $step = $request->get('step', PhotoService::STEP_RECEPTION);

        $photos = VehiclePhoto::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('step', $step)
            ->orderBy('view_type')
            ->orderBy('taken_at')
            ->get();

        $completion = $this->service->stepCompletion($vehicle, $step);
        $allowedSteps = $this->service->allowedSteps();
        $requiredViews = $this->service->requiredViewsForStep($step);

        return view('f09.index', compact('vehicle', 'photos', 'step', 'completion', 'allowedSteps', 'requiredViews'));
    }

    /**
     * Formulaire upload (simple et batch).
     */
    public function create(Vehicle $vehicle, Request $request): View
    {
        $step = $request->get('step', PhotoService::STEP_RECEPTION);
        $requiredViews = $this->service->requiredViewsForStep($step);
        $completion = $this->service->stepCompletion($vehicle, $step);

        return view('f09.upload', compact('vehicle', 'step', 'requiredViews', 'completion'));
    }

    /**
     * Upload d'une photo individuelle.
     */
    public function store(Vehicle $vehicle, UploadPhotoRequest $request): RedirectResponse
    {
        try {
            $this->service->uploadPhoto(
                $vehicle,
                $request->file('photo'),
                $request->only([
                    'step', 'view_type', 'reserve_id',
                    'location_text', 'gps_coordinates', 'gps_accuracy', 'comment',
                ])
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['photo' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('f09.index', ['vehicle' => $vehicle->id, 'step' => $request->step])
            ->with('success', 'Photo ajoutee.');
    }

    /**
     * Upload batch (plusieurs photos en une fois, drag&drop UI).
     */
    public function storeBatch(Vehicle $vehicle, BatchUploadPhotosRequest $request): RedirectResponse
    {
        $uploaded = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($request->input('photos', []) as $index => $meta) {
                $file = $request->file("photos.{$index}.file");
                if (!$file) {
                    $errors[] = "Ligne {$index} : fichier manquant.";
                    continue;
                }

                try {
                    $this->service->uploadPhoto(
                        $vehicle,
                        $file,
                        [
                            'step' => $request->input('step'),
                            'view_type' => $meta['view_type'],
                            'reserve_id' => $meta['reserve_id'] ?? null,
                            'location_text' => $request->input('location_text'),
                            'gps_coordinates' => $request->input('gps_coordinates'),
                            'gps_accuracy' => $request->input('gps_accuracy'),
                            'comment' => $meta['comment'] ?? null,
                        ]
                    );
                    $uploaded++;
                } catch (\Throwable $e) {
                    $errors[] = "Photo " . ($meta['view_type'] ?? '#' . $index) . " : " . $e->getMessage();
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['photos' => 'Echec batch : ' . $e->getMessage()])->withInput();
        }

        $message = "{$uploaded} photo(s) uploadee(s).";
        if (!empty($errors)) {
            $message .= ' ' . count($errors) . ' erreur(s).';
            return redirect()
                ->route('f09.index', ['vehicle' => $vehicle->id, 'step' => $request->step])
                ->with('warning', $message)
                ->with('batch_errors', $errors);
        }

        return redirect()
            ->route('f09.index', ['vehicle' => $vehicle->id, 'step' => $request->step])
            ->with('success', $message);
    }

    /**
     * Suppression d'une photo (RG-F09-07 : admin fonctionnel uniquement).
     */
    public function destroy(Vehicle $vehicle, VehiclePhoto $photo, Request $request): RedirectResponse
    {
        $request->validate(['motif' => ['required', 'string', 'min:10', 'max:500']]);

        if ($photo->vehicle_id !== $vehicle->id) {
            abort(404);
        }

        try {
            $this->service->deletePhoto($photo, $request->input('motif'));
        } catch (\Throwable $e) {
            return back()->withErrors(['delete' => $e->getMessage()]);
        }

        return redirect()
            ->route('f09.index', ['vehicle' => $vehicle->id, 'step' => $photo->step])
            ->with('success', 'Photo supprimee.');
    }
}
