<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\DeliveryReserve;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehiclePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;

/**
 * F09 - Service de gestion des photos vehicules.
 * MVP1 : seule l'etape 'reception' est geree (RG-F09-01).
 */
class PhotoService
{
    public const STEP_RECEPTION = 'reception';

    public const VIEWS_REQUIRED_RECEPTION = [
        'avant', 'arriere', 'cote_gauche', 'cote_droit',
        'habitacle', 'tableau_bord', 'plaque', 'chassis',
    ];

    public const VIEW_DOMMAGE = 'dommage';

    public const ALLOWED_STEPS_MVP1 = [self::STEP_RECEPTION];

    public function __construct(private PrmResolver $prm)
    {
    }

    /**
     * RG-F09-01 : liste des etapes autorisees en MVP1.
     */
    public function allowedSteps(): array
    {
        return self::ALLOWED_STEPS_MVP1;
    }

    /**
     * RG-F09-02 : vues obligatoires pour une etape donnee.
     */
    public function requiredViewsForStep(string $step): array
    {
        return match ($step) {
            self::STEP_RECEPTION => self::VIEWS_REQUIRED_RECEPTION,
            default => [],
        };
    }

    /**
     * Pourcentage de completion de l'etape pour un vehicule.
     */
    public function stepCompletion(Vehicle $vehicle, string $step): array
    {
        $required = $this->requiredViewsForStep($step);
        if (empty($required)) {
            return ['percent' => 100, 'missing' => [], 'present' => []];
        }

        $present = VehiclePhoto::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('step', $step)
            ->whereIn('view_type', $required)
            ->pluck('view_type')
            ->unique()
            ->values()
            ->toArray();

        $missing = array_values(array_diff($required, $present));

        return [
            'percent' => (int) round((count($present) / count($required)) * 100),
            'present' => $present,
            'missing' => $missing,
        ];
    }

    /**
     * Upload et enregistrement d'une photo (RG-F09-03, F09-04, F09-05, F09-06, CT-F09-*).
     *
     * @param array{step:string, view_type:string, reserve_id?:string, location_text?:string, gps_coordinates?:string, gps_accuracy?:float, mandatory?:bool, comment?:string} $meta
     */
    public function uploadPhoto(Vehicle $vehicle, UploadedFile $file, array $meta): VehiclePhoto
    {
        // CT-F09-02 : etape MVP1
        if (!in_array($meta['step'], $this->allowedSteps(), true)) {
            throw new RuntimeException("Etape '{$meta['step']}' non autorisee en MVP1 (seule 'reception' est permise).");
        }

        // CT-F09-03 : vue valide
        $allowedViews = array_merge($this->requiredViewsForStep($meta['step']), [self::VIEW_DOMMAGE, 'autre']);
        if (!in_array($meta['view_type'], $allowedViews, true)) {
            throw new RuntimeException("Vue '{$meta['view_type']}' invalide pour l'etape '{$meta['step']}'.");
        }

        // CT-F09-04 / F09-05 / F09-06 : MIME, taille, resolution via PrmResolver
        $this->assertFileWithinBounds($file);

        // CT-F09-07 : si reserve, elle doit appartenir a une delivery du vehicule
        if (!empty($meta['reserve_id'])) {
            $this->assertReserveBelongsToVehicle($meta['reserve_id'], $vehicle);
            // RG-F09-04 : view_type force a 'dommage' si attachee a une reserve
            $meta['view_type'] = self::VIEW_DOMMAGE;
        }

        // Dimensions + EXIF
        $imgInfo = $this->readImageInfo($file);

        // Stockage : storage/app/public/vehicles/{vehicle_id}/{step}/{photo_id}.{ext}
        $photoId = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $relativePath = "vehicles/{$vehicle->id}/{$meta['step']}/{$photoId}.{$ext}";

        // Redimensionnement cote long max 1920px (garde ratio). Original ecrase (on ne garde pas 2 fichiers).
        $this->storeResized($file, $relativePath, 1920);

        // Thumbnail 320px
        $thumbPath = "vehicles/{$vehicle->id}/{$meta['step']}/thumb_{$photoId}.{$ext}";
        $this->storeResized($file, $thumbPath, 320);

        $user = Auth::user();

        return VehiclePhoto::create([
            'id' => $photoId,
            'vehicle_id' => $vehicle->id,
            'photo_type' => $meta['step'] . '_' . $meta['view_type'],
            'step' => $meta['step'],
            'view_type' => $meta['view_type'],
            'file_path' => $relativePath,
            'thumbnail_path' => $thumbPath,
            'original_name' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'width' => $imgInfo['width'] ?? null,
            'height' => $imgInfo['height'] ?? null,
            'gps_latitude' => $imgInfo['gps_lat'] ?? null,
            'gps_longitude' => $imgInfo['gps_lng'] ?? null,
            'gps_coordinates' => $meta['gps_coordinates'] ?? null,
            'gps_accuracy' => $meta['gps_accuracy'] ?? null,
            'taken_at' => $imgInfo['taken_at'] ?? now(),
            'captured_at' => $imgInfo['taken_at'] ?? now(),
            'location_text' => $meta['location_text'] ?? null,
            'photographer_name_snapshot' => $user?->name ?? 'Inconnu',
            'uploaded_by' => $user?->id,
            'reserve_id' => $meta['reserve_id'] ?? null,
            'mandatory' => in_array($meta['view_type'], $this->requiredViewsForStep($meta['step']), true),
            'comment' => $meta['comment'] ?? null,
        ]);
    }

    /**
     * Suppression d'une photo (RG-F09-07 : reserve au admin fonctionnel).
     */
    public function deletePhoto(VehiclePhoto $photo, string $motif): void
    {
        $user = Auth::user();
        if (!$user || !$user->can('photos.manage')) {
            throw new RuntimeException('Suppression refusee : permission photos.manage requise.');
        }

        if ($photo->file_path) {
            Storage::disk('public')->delete($photo->file_path);
        }
        if ($photo->thumbnail_path) {
            Storage::disk('public')->delete($photo->thumbnail_path);
        }

        // On conserve la ligne en soft-delete serait ideal mais la table n'a pas de deleted_at.
        // Note : si deleted_at ajoute plus tard, remplacer par softDelete.
        $photo->delete();
    }

    private function assertFileWithinBounds(UploadedFile $file): void
    {
        $maxSizeMb = $this->prm->photoMaxSizeMB();
        $maxBytes = (int) ($maxSizeMb * 1024 * 1024);
        if ($file->getSize() > $maxBytes) {
            throw new RuntimeException("Fichier trop volumineux (max {$maxSizeMb} Mo).");
        }

        $allowedFormats = array_map('strtolower', $this->prm->photoAcceptedFormats());
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, $allowedFormats, true)) {
            throw new RuntimeException("Format '{$ext}' non autorise (autorises : " . implode(', ', $allowedFormats) . ').');
        }

        $mimeAllowed = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file->getMimeType(), $mimeAllowed, true)) {
            throw new RuntimeException("MIME '{$file->getMimeType()}' non autorise.");
        }

        // Dimensions minimales
        [$w, $h] = @getimagesize($file->getPathname()) ?: [0, 0];
        $minWidth = $this->prm->photoMinWidthPx();
        if ($w < $minWidth) {
            throw new RuntimeException("Largeur insuffisante (min {$minWidth} px, fournie : {$w} px).");
        }
    }

    private function assertReserveBelongsToVehicle(string $reserveId, Vehicle $vehicle): void
    {
        $reserve = DeliveryReserve::query()
            ->where('id', $reserveId)
            ->whereHas('delivery', fn ($q) => $q->where('vehicle_id', $vehicle->id))
            ->first();

        if (!$reserve) {
            throw new RuntimeException('La reserve referencee n\'appartient pas a ce vehicule (CT-F09-07).');
        }
    }

    private function readImageInfo(UploadedFile $file): array
    {
        $info = [];
        [$w, $h] = @getimagesize($file->getPathname()) ?: [null, null];
        $info['width'] = $w;
        $info['height'] = $h;

        // EXIF (RG-F09-05 : taken_at via EXIF si dispo, fallback uploaded_at)
        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            try {
                $exif = @exif_read_data($file->getPathname(), 'EXIF', true);
                if ($exif !== false) {
                    if (!empty($exif['EXIF']['DateTimeOriginal'])) {
                        $info['taken_at'] = \Carbon\Carbon::createFromFormat('Y:m:d H:i:s', $exif['EXIF']['DateTimeOriginal']);
                    }
                    if (!empty($exif['GPS']['GPSLatitude']) && !empty($exif['GPS']['GPSLongitude'])) {
                        $info['gps_lat'] = $this->gpsToDecimal($exif['GPS']['GPSLatitude'], $exif['GPS']['GPSLatitudeRef'] ?? 'N');
                        $info['gps_lng'] = $this->gpsToDecimal($exif['GPS']['GPSLongitude'], $exif['GPS']['GPSLongitudeRef'] ?? 'E');
                    }
                }
            } catch (\Throwable) {
                // ignore EXIF errors silently
            }
        }

        return $info;
    }

    private function gpsToDecimal(array $dms, string $ref): float
    {
        $parse = function (string $frac): float {
            if (!str_contains($frac, '/')) {
                return (float) $frac;
            }
            [$num, $den] = explode('/', $frac);
            return $den > 0 ? $num / $den : 0.0;
        };
        $deg = $parse($dms[0]);
        $min = $parse($dms[1]);
        $sec = $parse($dms[2]);
        $dec = $deg + ($min / 60) + ($sec / 3600);
        return in_array(strtoupper($ref), ['S', 'W'], true) ? -$dec : $dec;
    }

    private function storeResized(UploadedFile $file, string $relativePath, int $maxSide): void
    {
        try {
            $image = Image::read($file->getPathname());
            $image->scaleDown(width: $maxSide, height: $maxSide);
            Storage::disk('public')->put($relativePath, (string) $image->encode());
        } catch (\Throwable $e) {
            // Fallback : copie brute si redimensionnement echoue
            Storage::disk('public')->put($relativePath, file_get_contents($file->getPathname()));
        }
    }
}
