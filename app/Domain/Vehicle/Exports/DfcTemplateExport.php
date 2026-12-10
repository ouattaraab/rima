<?php

namespace App\Domain\Vehicle\Exports;

use App\Domain\Referential\Models\Bank;
use App\Domain\Vehicle\Models\Vehicle;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Template Excel pour import des données DFC.
 * Colonnes : immatriculation (clé) + 8 champs DFC.
 */
class DfcTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Template DFC';
    }

    public function headings(): array
    {
        return [
            'immatriculation',
            'code_immo_dfc',
            'mode_financement',
            'banque',
            'numero_contrat',
            'date_debut_prelevement',
            'date_fin_prelevement',
            'montant_prelevement',
            'duree_prelevement_mois',
        ];
    }

    public function array(): array
    {
        // Récupère jusqu'à 10 véhicules existants pour pré-remplir la 1ère colonne
        $samples = Vehicle::whereNotNull('registration_number')
            ->orderBy('registration_number')
            ->limit(10)
            ->pluck('registration_number')
            ->toArray();

        if (empty($samples)) {
            return [
                ['AB 1234 CI', '1234567', 'Leasing', 'SGBCI', 'CTR-2025-001', '01/02/2025', '01/02/2030', '250000.00', '60'],
            ];
        }

        $rows = [];
        foreach ($samples as $i => $reg) {
            $rows[] = $i === 0
                ? [$reg, '1234567', 'Leasing', 'SGBCI', 'CTR-2025-001', '01/02/2025', '01/02/2030', '250000.00', '60']
                : [$reg, '', '', '', '', '', '', '', ''];
        }
        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, 'B' => 16, 'C' => 18, 'D' => 22,
            'E' => 22, 'F' => 22, 'G' => 22, 'H' => 20, 'I' => 22,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = 'I';

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']], // Bleu DFC
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E40AF']],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Ligne 2 = exemple (italique, bg léger)
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '64748B'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
        ]);

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $event->sheet->getParent();
                $maxRow = 2000;

                $banks = Bank::where('is_active', true)->orderBy('name')->pluck('name')->toArray();

                // Feuille cachée pour les banques
                $refSheet = $spreadsheet->createSheet();
                $refSheet->setTitle('Referentiels');
                $refSheet->setCellValue('A1', 'Banques');
                foreach ($banks as $i => $b) {
                    $refSheet->setCellValue('A' . ($i + 2), $b);
                }
                $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                // Dropdowns inline
                $inline = [
                    'C' => ['Leasing', 'Direct'],
                    'I' => ['12', '24', '36', '48', '60'],
                ];
                foreach ($inline as $col => $values) {
                    $v = new DataValidation();
                    $v->setType(DataValidation::TYPE_LIST);
                    $v->setFormula1('"' . implode(',', $values) . '"');
                    $v->setAllowBlank(true);
                    $v->setShowDropDown(true);
                    $v->setShowErrorMessage(true);
                    $v->setErrorStyle(DataValidation::STYLE_STOP);
                    $v->setErrorTitle('Valeur invalide');
                    $v->setError('Veuillez selectionner une valeur dans la liste.');

                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->getCell("{$col}{$row}")->setDataValidation(clone $v);
                    }
                }

                // Dropdown banques depuis feuille cachée
                if (count($banks) > 0) {
                    $lastRow = count($banks) + 1;
                    $formula = "Referentiels!\$A\$2:\$A\${$lastRow}";

                    $v = new DataValidation();
                    $v->setType(DataValidation::TYPE_LIST);
                    $v->setFormula1($formula);
                    $v->setAllowBlank(true);
                    $v->setShowDropDown(true);
                    $v->setShowErrorMessage(true);
                    $v->setErrorStyle(DataValidation::STYLE_STOP);
                    $v->setErrorTitle('Banque invalide');
                    $v->setError('Veuillez selectionner une banque dans la liste.');

                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->getCell("D{$row}")->setDataValidation(clone $v);
                    }
                }

                // Feuille "Notice" avec les instructions
                $notice = $spreadsheet->createSheet();
                $notice->setTitle('Notice');
                $notice->setCellValue('A1', 'NOTICE D\'IMPORT DFC');
                $notice->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1D4ED8']],
                ]);
                $instructions = [
                    '',
                    '1. La colonne "immatriculation" est la CLÉ UNIQUE : chaque ligne met à jour le véhicule existant portant cette immatriculation.',
                    '2. Aucun véhicule n\'est créé ni supprimé. Aucune donnée métier (marque, modèle, châssis) n\'est modifiée.',
                    '3. Si l\'immatriculation ne correspond à aucun véhicule, la ligne est ignorée (signalée dans le rapport).',
                    '4. Les cellules vides ne modifient pas le champ existant. Pour effacer une valeur, utilisez le formulaire web.',
                    '',
                    'FORMATS ATTENDUS :',
                    '  • code_immo_dfc : 1 à 7 chiffres',
                    '  • mode_financement : "Leasing" ou "Direct"',
                    '  • banque : voir liste déroulante (uniquement si Leasing)',
                    '  • numero_contrat : texte libre',
                    '  • date_debut_prelevement / date_fin_prelevement : format JJ/MM/AAAA',
                    '  • montant_prelevement : décimal (ex: 250000.00 ou 250000,00)',
                    '  • duree_prelevement_mois : 12, 24, 36, 48 ou 60',
                    '',
                    'CONTRÔLES :',
                    '  • Si mode_financement = "Leasing" → banque, contrat, dates et montant sont attendus',
                    '  • Si mode_financement = "Direct" → seuls code_immo_dfc et financing_mode suffisent',
                ];
                foreach ($instructions as $i => $line) {
                    $notice->setCellValue('A' . ($i + 2), $line);
                }
                $notice->getColumnDimension('A')->setWidth(110);

                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }
}
