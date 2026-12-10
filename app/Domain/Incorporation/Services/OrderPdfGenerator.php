<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * F05 - Genere la lettre de commande en PDF via DomPDF + template Blade.
 *
 * Le PDF est stocke dans storage/app/orders/{order_id}/vN/ et son chemin est
 * retourne pour etre persiste dans order_versions.pdf_path.
 */
class OrderPdfGenerator
{
    public function __construct(protected PrmResolver $prm)
    {
    }

    /**
     * @return string chemin relatif (storage disk 'local')
     */
    public function generate(Order $order, int $versionNumber): string
    {
        $order->loadMissing(['lines.programLine', 'creator']);

        $data = $this->buildViewData($order, $versionNumber);

        $pdf = Pdf::loadView('pdf.order_letter', $data)
            ->setPaper('a4', 'portrait');

        $relative = sprintf('orders/%s/v%d/%s_v%d.pdf', $order->id, $versionNumber, $order->order_number, $versionNumber);
        Storage::disk('local')->put($relative, $pdf->output());

        return $relative;
    }

    /**
     * Preparation des donnees communes PDF / Word / preview.
     *
     * @return array<string,mixed>
     */
    public function buildViewData(Order $order, int $versionNumber): array
    {
        $tva = $this->prm->tvaPercent();
        return [
            'order' => $order,
            'versionNumber' => $versionNumber,
            'tvaPercent' => $tva,
            'issuedAt' => now()->format('d/m/Y'),
            'hypothese' => 'H2', // template provisoire : voir docs/HYPOTHESES_TRAVAIL_MVP1.md
        ];
    }
}
