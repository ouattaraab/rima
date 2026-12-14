<?php

namespace App\Domain\Vehicle\Exports;

use App\Domain\Referential\Models\Brand;
use App\Domain\Referential\Models\InsuranceCompany;
use App\Domain\Referential\Models\Structure;
use App\Domain\Referential\Models\VehicleCategory;
use App\Domain\Referential\Models\VehicleType;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class AutosTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function title(): string { return 'Template Autos'; }

    public function headings(): array
    {
        return [
            'immatriculation', 'immatriculation_provisoire', 'n_chassis',
            'type_vehicule', 'categorie', 'marque', 'modele', 'couleur',
            'cylindree', 'carburant', 'transmission', 'places', 'charge_utile',
            'kilometrage', 'statut', 'structure', 'equipements_speciaux',
            'date_mise_en_circulation', 'type_contrat', 'date_controle_technique',
            'assure', 'compagnie_assurance', 'numero_police',
            'debut_assurance', 'fin_assurance', 'matricule_conducteur', 'permis_conducteur',
            'arceaux',
        ];
    }

    public function array(): array
    {
        return [[
            'AB 1234 CI', '', 'JTEBU14R20K123456', 'SUV', 'SUV', 'Toyota', 'RAV4', 'Blanc',
            '2500', 'Essence', 'Automatique', '5', '', '15000', 'En service',
            'DRA-Direction Regionale Abidjan', '', '15/01/2022', 'Flotte', '15/03/2025',
            'Oui', 'SUNU Assurances', 'POL456', '01/01/2025', '31/12/2025', 'AB12345', 'P12345678',
        ]];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, 'B' => 22, 'C' => 22, 'D' => 14, 'E' => 18, 'F' => 18, 'G' => 22,
            'H' => 12, 'I' => 12, 'J' => 14, 'K' => 16, 'L' => 10, 'M' => 14, 'N' => 14,
            'O' => 16, 'P' => 38, 'Q' => 20, 'R' => 22, 'S' => 16, 'T' => 22, 'U' => 10,
            'V' => 24, 'W' => 16, 'X' => 16, 'Y' => 16, 'Z' => 22, 'AA' => 22, 'AB' => 12,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle("A1:AA1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0EA5E9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0284C7']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle("A2:AA2")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '64748B'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F9FF']],
        ]);
        return [];
    }

    private function sanitizeName(string $name): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_]/', '_', $name);
        if (is_numeric($sanitized[0] ?? '0')) $sanitized = '_' . $sanitized;
        return $sanitized;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $event->sheet->getParent();
                $maxRow = 500;

                try {
                    $vehicleTypes = VehicleType::where('is_active', true)
                        ->where('name', '!=', 'Moto')
                        ->orderBy('name')->pluck('name')->toArray();
                } catch (\Exception $e) { $vehicleTypes = ['Voiture', 'SUV', 'Pick-up', 'Camion', 'Utilitaire', 'Bus']; }

                try {
                    $categories = VehicleCategory::where('is_active', true)
                        ->where('name', '!=', 'Moto')
                        ->orderBy('name')->pluck('name')->toArray();
                } catch (\Exception $e) { $categories = []; }

                try {
                    $brands = Brand::where('is_active', true)->orderBy('name')->pluck('name')->toArray();
                    $brandsWithModels = Brand::where('is_active', true)->orderBy('name')
                        ->with(['vehicleModels' => fn($q) => $q->where('is_active', true)->orderBy('name')])
                        ->get();
                } catch (\Exception $e) { $brands = []; $brandsWithModels = collect(); }

                try {
                    $structures = Structure::where('is_active', true)->orderBy('code')->get()
                        ->map(fn($s) => $s->code . '-' . $s->name . ($s->sigle ? ' (' . $s->sigle . ')' : ''))
                        ->toArray();
                } catch (\Exception $e) { $structures = []; }

                try {
                    $insurances = InsuranceCompany::where('is_active', true)->orderBy('name')->pluck('name')->toArray();
                } catch (\Exception $e) { $insurances = []; }

                $colors = ['Blanc', 'Noir', 'Gris', 'Bleu', 'Rouge', 'Vert', 'Jaune', 'Beige', 'Marron', 'Autre'];
                $fuelTypes = ['Essence', 'Gasoil', 'Hybride', 'Electrique'];
                $transmissions = ['Automatique', 'Manuelle'];
                $statuses = ['En service', 'En reparation', 'Reforme', 'Cede'];
                $contractTypes = ['Sous contrat', 'Flotte'];
                $yesNo = ['Oui', 'Non'];

                $refSheet = $spreadsheet->createSheet();
                $refSheet->setTitle('Referentiels');

                $refColumns = [
                    'A' => ['header' => 'Marques', 'data' => $brands],
                    'B' => ['header' => 'Structures', 'data' => $structures],
                    'C' => ['header' => 'Assurances', 'data' => $insurances],
                    'D' => ['header' => 'Categories', 'data' => $categories],
                    'E' => ['header' => 'TypesVehicule', 'data' => $vehicleTypes],
                ];
                foreach ($refColumns as $col => $info) {
                    $refSheet->setCellValue("{$col}1", $info['header']);
                    foreach ($info['data'] as $i => $value) {
                        $refSheet->setCellValue("{$col}" . ($i + 2), $value);
                    }
                }

                $brandColIndex = 6;
                foreach ($brandsWithModels as $brand) {
                    $brandModels = $brand->vehicleModels->pluck('name')->toArray();
                    if (empty($brandModels)) continue;
                    $colLetter = Coordinate::stringFromColumnIndex($brandColIndex);
                    $refSheet->setCellValue("{$colLetter}1", $brand->name);
                    foreach ($brandModels as $i => $modelName) {
                        $refSheet->setCellValue("{$colLetter}" . ($i + 2), $modelName);
                    }
                    $sanitizedName = $this->sanitizeName($brand->name);
                    $lastModelRow = count($brandModels) + 1;
                    $namedRange = new NamedRange($sanitizedName, $refSheet, "\${$colLetter}\$2:\${$colLetter}\${$lastModelRow}");
                    $spreadsheet->addNamedRange($namedRange);
                    $brandColIndex++;
                }
                $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $inlineDropdowns = [
                    'H' => $colors, 'J' => $fuelTypes, 'K' => $transmissions,
                    'O' => $statuses, 'S' => $contractTypes, 'U' => $yesNo,
                    'AB' => $yesNo,
                ];
                foreach ($inlineDropdowns as $col => $values) {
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

                $refDropdowns = [
                    'D' => ['col' => 'E', 'count' => count($vehicleTypes)],
                    'E' => ['col' => 'D', 'count' => count($categories)],
                    'F' => ['col' => 'A', 'count' => count($brands)],
                    'P' => ['col' => 'B', 'count' => count($structures)],
                    'V' => ['col' => 'C', 'count' => count($insurances)],
                ];
                foreach ($refDropdowns as $templateCol => $ref) {
                    if ($ref['count'] === 0) continue;
                    $lastRow = $ref['count'] + 1;
                    $formula = "Referentiels!\${$ref['col']}\$2:\${$ref['col']}\${$lastRow}";
                    $v = new DataValidation();
                    $v->setType(DataValidation::TYPE_LIST);
                    $v->setFormula1($formula);
                    $v->setAllowBlank(true);
                    $v->setShowDropDown(true);
                    $v->setShowErrorMessage(true);
                    $v->setErrorStyle(DataValidation::STYLE_STOP);
                    $v->setErrorTitle('Valeur invalide');
                    $v->setError('Veuillez selectionner une valeur dans la liste.');
                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->getCell("{$templateCol}{$row}")->setDataValidation(clone $v);
                    }
                }

                for ($row = 2; $row <= $maxRow; $row++) {
                    $v = new DataValidation();
                    $v->setType(DataValidation::TYPE_LIST);
                    $v->setFormula1('INDIRECT(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(F' . $row . '," ","_"),"-","_"),".","_"))');
                    $v->setAllowBlank(true);
                    $v->setShowDropDown(true);
                    $v->setShowErrorMessage(false);
                    $sheet->getCell("G{$row}")->setDataValidation($v);
                }

                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }
}
