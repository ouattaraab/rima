<?php

namespace App\Domain\Vehicle\Exports;

use App\Domain\Vehicle\Models\Vehicle;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Template Excel pour import des données DBCG.
 * Colonnes : immatriculation (clé) + 4 champs DBCG.
 */
class DbcgTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Template DBCG';
    }

    public function headings(): array
    {
        return [
            'immatriculation',
            'code_immo_dbcg',
            'code_equipement',
            'date_debut_contrat',
            'date_mise_disposition',
        ];
    }

    public function array(): array
    {
        $samples = Vehicle::whereNotNull('registration_number')
            ->orderBy('registration_number')
            ->limit(10)
            ->pluck('registration_number')
            ->toArray();

        if (empty($samples)) {
            return [
                ['AB 1234 CI', '1234567', 'AB12CD34', '01/02/2025', '15/02/2025'],
            ];
        }

        $rows = [];
        foreach ($samples as $i => $reg) {
            $rows[] = $i === 0
                ? [$reg, '1234567', 'AB12CD34', '01/02/2025', '15/02/2025']
                : [$reg, '', '', '', ''];
        }
        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, 'B' => 16, 'C' => 18, 'D' => 22, 'E' => 24,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = 'E';

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '9333EA']], // Violet DBCG
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '7E22CE']],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '64748B'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FAF5FF']],
        ]);

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $spreadsheet = $event->sheet->getParent();

                // Feuille "Notice" avec les instructions
                $notice = $spreadsheet->createSheet();
                $notice->setTitle('Notice');
                $notice->setCellValue('A1', 'NOTICE D\'IMPORT DBCG');
                $notice->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '9333EA']],
                ]);
                $instructions = [
                    '',
                    '1. La colonne "immatriculation" est la CLÉ UNIQUE : chaque ligne met à jour le véhicule existant portant cette immatriculation.',
                    '2. Aucun véhicule n\'est créé ni supprimé. Aucune donnée métier (marque, modèle, châssis) n\'est modifiée.',
                    '3. Si l\'immatriculation ne correspond à aucun véhicule, la ligne est ignorée (signalée dans le rapport).',
                    '4. Les cellules vides ne modifient pas le champ existant. Pour effacer une valeur, utilisez le formulaire web.',
                    '',
                    'FORMATS ATTENDUS :',
                    '  • code_immo_dbcg : 1 à 13 caracteres (lettres, chiffres et tirets autorises, ex: 22004M13-161)',
                    '  • code_equipement : 1 à 8 caractères alphanumériques (lettres et chiffres, ex: AB12CD34)',
                    '  • date_debut_contrat : format JJ/MM/AAAA',
                    '  • date_mise_disposition : format JJ/MM/AAAA',
                    '',
                    'RÈGLES DE COMPLÉTUDE :',
                    '  • Pour un véhicule "Sous contrat" : code_equipement, code_immo_dbcg, date_debut_contrat et date_mise_disposition sont attendus',
                    '  • Pour un véhicule "Flotte" : code_equipement et code_immo_dbcg suffisent',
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
