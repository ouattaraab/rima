<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Order;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;

/**
 * F05 - Genere la lettre de commande en Word via PhpWord.
 *
 * Deux modes :
 * - si storage/app/templates/F05_Order_Letter_Template.docx existe : utilise TemplateProcessor (preserve la mise en page client)
 * - sinon : construit un document basique conforme a l'hypothese H2 (docs/HYPOTHESES_TRAVAIL_MVP1.md)
 */
class OrderWordGenerator
{
    public function __construct(protected PrmResolver $prm)
    {
    }

    public function generate(Order $order, int $versionNumber): string
    {
        $order->loadMissing(['lines.programLine']);

        $relative = sprintf('orders/%s/v%d/%s_v%d.docx', $order->id, $versionNumber, $order->order_number, $versionNumber);
        $templatePath = Storage::disk('local')->path('templates/F05_Order_Letter_Template.docx');

        if (file_exists($templatePath)) {
            $this->fillTemplate($order, $versionNumber, $templatePath, $relative);
        } else {
            $this->buildFromScratch($order, $versionNumber, $relative);
        }

        return $relative;
    }

    protected function fillTemplate(Order $order, int $versionNumber, string $templatePath, string $outRelative): void
    {
        $processor = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);
        $processor->setValue('order_number', $order->order_number);
        $processor->setValue('version', (string) $versionNumber);
        $processor->setValue('issued_at', now()->format('d/m/Y'));
        $processor->setValue('dealer_id', (string) $order->dealer_id);
        $processor->setValue('financing_mode', (string) $order->financing_mode);
        $processor->setValue('total_ht', number_format((float) $order->total_amount_ht, 0, ',', ' '));
        $processor->setValue('total_ttc', number_format((float) $order->total_amount_ttc, 0, ',', ' '));
        $processor->setValue('tva_percent', (string) $this->prm->tvaPercent());
        $processor->setValue('delivery_terms', (string) ($order->delivery_terms ?? '—'));

        // Lignes dynamiques (si le template contient un ${line_X} repete)
        try {
            $count = $order->lines->count();
            $processor->cloneRow('line_num', $count);
            $i = 1;
            foreach ($order->lines as $line) {
                $processor->setValue("line_num#{$i}", (string) $i);
                $processor->setValue("line_code#{$i}", (string) $line->model_code);
                $processor->setValue("line_qty#{$i}", (string) $line->quantity);
                $processor->setValue("line_price#{$i}", number_format((float) $line->retained_price, 0, ',', ' '));
                $processor->setValue("line_total#{$i}", number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' '));
                $i++;
            }
        } catch (\Throwable $e) {
            // Le template n'a pas de section lignes dynamiques - ignorer.
        }

        $fullPath = Storage::disk('local')->path($outRelative);
        @mkdir(dirname($fullPath), 0775, true);
        $processor->saveAs($fullPath);
    }

    /**
     * Fallback : template basique conforme a H2 quand le modele client n'est pas fourni.
     */
    protected function buildFromScratch(Order $order, int $versionNumber, string $outRelative): void
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => Converter::cmToTwip(2),
            'marginBottom' => Converter::cmToTwip(2),
            'marginLeft' => Converter::cmToTwip(2),
            'marginRight' => Converter::cmToTwip(2),
        ]);

        // Entete
        $header = $section->addHeader();
        $header->addText('SODECI — Direction Logistique Approvisionnement', ['bold' => true, 'size' => 10]);
        $header->addText('Lettre de commande ' . $order->order_number . ' (v' . $versionNumber . ')', ['size' => 9]);

        // Date et reference
        $section->addText('Abidjan, le ' . now()->format('d/m/Y'), ['bold' => true]);
        $section->addText('Référence : ' . $order->order_number);
        $section->addTextBreak(1);

        $section->addText('LETTRE DE COMMANDE', ['bold' => true, 'size' => 14], ['alignment' => 'center']);
        $section->addTextBreak(1);

        $section->addText('À : Concessionnaire ID ' . ($order->dealer_id ?? '—'), ['bold' => true]);
        $section->addTextBreak(1);
        $section->addText('Objet : Commande de véhicules — programme ' . now()->format('Y'));
        $section->addTextBreak(1);

        $section->addText('Par la présente, nous confirmons notre commande portant sur les véhicules suivants :');
        $section->addTextBreak(1);

        // Tableau des lignes
        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '999999',
            'cellMargin' => 80,
        ]);
        $table->addRow(400, ['tblHeader' => true]);
        $headerStyle = ['bold' => true, 'size' => 10];
        $table->addCell(500)->addText('N°', $headerStyle);
        $table->addCell(2500)->addText('Code modèle', $headerStyle);
        $table->addCell(700)->addText('Qté', $headerStyle);
        $table->addCell(2200)->addText('Prix unitaire HT', $headerStyle);
        $table->addCell(2200)->addText('Total HT', $headerStyle);

        $i = 1;
        foreach ($order->lines as $line) {
            $table->addRow();
            $table->addCell(500)->addText((string) $i);
            $table->addCell(2500)->addText((string) $line->model_code);
            $table->addCell(700)->addText((string) $line->quantity);
            $table->addCell(2200)->addText(number_format((float) $line->retained_price, 0, ',', ' ') . ' FCFA');
            $table->addCell(2200)->addText(number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' ') . ' FCFA');
            $i++;
        }

        $section->addTextBreak(1);

        $ht = (float) $order->total_amount_ht;
        $ttc = (float) $order->total_amount_ttc;
        $tva = $this->prm->tvaPercent();
        $section->addText('Total HT  : ' . number_format($ht, 0, ',', ' ') . ' FCFA', ['bold' => true]);
        $section->addText('TVA ' . $tva . '% : ' . number_format($ttc - $ht, 0, ',', ' ') . ' FCFA');
        $section->addText('TOTAL TTC : ' . number_format($ttc, 0, ',', ' ') . ' FCFA', ['bold' => true]);
        $section->addTextBreak(1);

        if ($order->delivery_terms) {
            $section->addText('Cadence de livraison : ' . $order->delivery_terms);
        }
        if ($order->expected_delivery_date) {
            $section->addText('Date de livraison souhaitée : ' . $order->expected_delivery_date->format('d/m/Y'));
        }
        $section->addText('Modalités de paiement : ' . ($order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres'));

        $section->addTextBreak(3);
        $section->addText('Pour SODECI,                                    Date et signature', ['bold' => true]);
        $section->addTextBreak(2);

        $footer = $section->addFooter();
        $footer->addPreserveText('Page {PAGE} / {NUMPAGES}', ['size' => 9], ['alignment' => 'center']);

        $fullPath = Storage::disk('local')->path($outRelative);
        @mkdir(dirname($fullPath), 0775, true);
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($fullPath);
    }
}
