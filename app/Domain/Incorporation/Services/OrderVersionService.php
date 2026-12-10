<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * F05 - Service de versionnage des lettres de commande.
 *
 * RG-F05-04 : chaque modification apres envoi cree une nouvelle version (is_modificatrice=true + motif).
 * RG-F05-05 : max PRM-16 modifications (version 1 + 3 modificatrices = 4 au total).
 */
class OrderVersionService
{
    public function __construct(
        protected OrderPdfGenerator $pdfGenerator,
        protected OrderWordGenerator $wordGenerator,
        protected PrmResolver $prm,
    ) {
    }

    /**
     * Cree une version initiale (v1) : PDF + Word + snapshot.
     */
    public function createInitial(Order $order): OrderVersion
    {
        return DB::transaction(function () use ($order) {
            $pdfPath = $this->pdfGenerator->generate($order, 1);
            $wordPath = $this->wordGenerator->generate($order, 1);

            return OrderVersion::create([
                'order_id' => $order->id,
                'version_number' => 1,
                'pdf_path' => $pdfPath,
                'word_path' => $wordPath,
                'is_modificatrice' => false,
                'snapshot_data' => $this->buildSnapshot($order),
                'created_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Cree une version modificatrice (RG-F05-04 + CT-F05-05).
     */
    public function createModificatrice(Order $order, string $motif): OrderVersion
    {
        $existing = $order->versions()->count();
        $max = $this->prm->maxOrderModifications();
        // Version 1 = initiale, puis modificatrices. On autorise au total 1 + max modifications.
        if ($existing >= (1 + $max)) {
            throw new RuntimeException("Nombre maximum de modifications atteint (PRM-16 = {$max}).");
        }

        return DB::transaction(function () use ($order, $motif, $existing) {
            $nextVersion = $existing + 1;
            $pdfPath = $this->pdfGenerator->generate($order, $nextVersion);
            $wordPath = $this->wordGenerator->generate($order, $nextVersion);

            $order->update(['current_version' => $nextVersion]);

            return OrderVersion::create([
                'order_id' => $order->id,
                'version_number' => $nextVersion,
                'pdf_path' => $pdfPath,
                'word_path' => $wordPath,
                'is_modificatrice' => true,
                'modification_motif' => $motif,
                'snapshot_data' => $this->buildSnapshot($order),
                'created_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Enregistre le scan signe sur la version courante (RG-F05-07/09).
     */
    public function attachSigned(OrderVersion $version, UploadedFile $file, string $signedBy, ?string $signedAt = null): OrderVersion
    {
        $relative = sprintf('orders/%s/v%d/signed_%s', $version->order_id, $version->version_number, $file->getClientOriginalName());
        $stored = Storage::disk('local')->putFileAs(
            dirname($relative),
            $file,
            basename($relative)
        );

        $version->update([
            'signed_version_path' => $stored,
            'signed_at' => $signedAt ?? now()->toDateString(),
            'signed_by' => $signedBy,
        ]);

        return $version->fresh();
    }

    /**
     * Snapshot des données de la commande au moment de la génération.
     *
     * RG-F05-07 : « la lettre reprend le code équipement et les caractéristiques
     * du modèle de la grille F41 en vigueur ». Les attributs clés de la grille
     * (brand, model, warranty, référence prix, version grille) sont copiés ici
     * pour que la lettre soit figée même si F41 change par la suite.
     * Conforme RG-F42-11 (non-rétroactivité).
     *
     * @return array<string,mixed>
     */
    protected function buildSnapshot(Order $order): array
    {
        $order->loadMissing('lines');

        // Charge les modèles F41 actifs correspondants aux lignes.
        $modelCodes = $order->lines->pluck('model_code')->unique()->filter()->all();
        $gridModels = \App\Domain\VehicleGrid\Models\GridModel::with('grid')
            ->whereIn('code', $modelCodes)
            ->where('status', 'active')
            ->get()
            ->keyBy('code');

        return [
            'order_number' => $order->order_number,
            'dealer_id' => $order->dealer_id,
            'financing_mode' => $order->financing_mode,
            'status' => $order->status,
            'expected_delivery_date' => $order->expected_delivery_date?->toDateString(),
            'delivery_terms' => $order->delivery_terms,
            'total_amount_ht' => $order->total_amount_ht,
            'total_amount_ttc' => $order->total_amount_ttc,
            'tva_percent_at_generation' => $this->prm->tvaPercent(),
            'generated_at' => now()->toIso8601String(),
            'lines' => $order->lines->map(function ($l) use ($gridModels) {
                $gm = $gridModels->get($l->model_code);
                return [
                    'program_line_id' => $l->program_line_id,
                    'model_code' => $l->model_code,
                    'retained_price' => $l->retained_price,
                    'quantity' => $l->quantity,
                    'validated_quantity_at_order' => $l->validated_quantity_at_order,
                    // RG-F05-07 : figeage grille F41.
                    'grid_snapshot' => $gm ? [
                        'brand' => $gm->brand,
                        'model' => $gm->model,
                        'version' => $gm->version,
                        'category_code' => $gm->category_code,
                        'usage' => $gm->usage,
                        'reference_price' => (float) $gm->reference_price,
                        'price_date' => $gm->price_date?->toDateString(),
                        'warranty_duration_months' => $gm->warranty_duration_months,
                        'warranty_km' => $gm->warranty_km,
                        'delivery_lead_weeks' => $gm->delivery_lead_weeks,
                        'grid_version' => $gm->grid?->version,
                    ] : null,
                ];
            })->all(),
        ];
    }
}
