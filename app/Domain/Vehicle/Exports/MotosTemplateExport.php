<?php

namespace App\Domain\Vehicle\Exports;

use App\Domain\Referential\Models\Brand;
use App\Domain\Referential\Models\InsuranceCompany;
use App\Domain\Referential\Models\Structure;
use App\Domain\Referential\Models\VehicleCategory;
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

class MotosTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Template Motos';
    }

    public function headings(): array
    {
        return [
            'immatriculation',
            'immatriculation_provisoire',
            'n_chassis',
            'categorie',
            'marque',
            'modele',
            'couleur',
            'cylindree',
            'carburant',
            'transmission',
            'places',
            'charge_utile',
            'kilometrage',
            'statut',
            'structure',
            'equipements_speciaux',
            'date_mise_en_circulation',
            'type_contrat',
            'date_controle_technique',
            'assure',
            'compagnie_assurance',
            'numero_police',
            'debut_assurance',
            'fin_assurance',
            'matricule_conducteur',
            'permis_conducteur',
        ];
    }

    public function array(): array
    {
        return [
            [
                'AB 1234 CI',
                '',
                'JH2MC1300EK000001',
                'Moto',
                'Yamaha',
                'YBR125E',
                'Noir',
                '125',
                'Essence',
                '',
                '2',
                '',
                '5000',
                'En service',
                'DRA-Direction Regionale Abidjan',
                '',
                '01/01/2020',
                'Flotte',
                '15/01/2025',
                'Oui',
                'SUNU Assurances',
                'POL123',
                '01/01/2025',
                '31/12/2025',
                'AB12345',
                'P12345678',
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, 'B' => 22, 'C' => 22, 'D' => 14,
            'E' => 18, 'F' => 22, 'G' => 12, 'H' => 12,
            'I' => 14, 'J' => 16, 'K' => 10, 'L' => 14,
            'M' => 14, 'N' => 16, 'O' => 38, 'P' => 20,
            'Q' => 22, 'R' => 16, 'S' => 22, 'T' => 10,
            'U' => 24, 'V' => 16, 'W' => 16, 'X' => 16,
            'Y' => 22, 'Z' => 22,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = 'Z';

        // Header row styling
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2DB56B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '229E56']],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Example row styling (light green background)
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '64748B'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
        ]);

        return [];
    }

    /**
     * Sanitize a string to be a valid Excel Named Range name.
     * Replaces spaces, dashes, dots, accented chars with underscores.
     * Ensures it starts with a letter or underscore.
     */
    private function sanitizeName(string $name): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_]/', '_', $name);

        // Named ranges must start with a letter or underscore
        if (is_numeric($sanitized[0] ?? '0')) {
            $sanitized = '_' . $sanitized;
        }

        return $sanitized;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $event->sheet->getParent();
                $maxRow = 500;

                // ── Données dynamiques depuis la BDD ──
                $categories = VehicleCategory::where('is_active', true)->orderBy('name')->pluck('name')->toArray();
                $brands = Brand::where('is_active', true)->orderBy('name')->pluck('name')->toArray();
                $brandsWithModels = Brand::where('is_active', true)
                    ->orderBy('name')
                    ->with(['vehicleModels' => fn($q) => $q->where('is_active', true)->orderBy('name')])
                    ->get();
                $structures = Structure::where('is_active', true)->orderBy('code')
                    ->get()
                    ->map(fn($s) => $s->code . '-' . $s->name . ($s->sigle ? ' (' . $s->sigle . ')' : ''))
                    ->toArray();
                $insurances = InsuranceCompany::where('is_active', true)->orderBy('name')->pluck('name')->toArray();

                // ── Données fixes ──
                $colors = ['Blanc', 'Noir', 'Gris', 'Bleu', 'Rouge', 'Vert', 'Jaune', 'Beige', 'Marron', 'Autre'];
                $fuelTypes = ['Essence', 'Gasoil', 'Hybride', 'Electrique'];
                $transmissions = ['Automatique', 'Manuelle'];
                $statuses = ['En service', 'En reparation', 'En sortie', 'Sorti', 'Annule'];
                $contractTypes = ['Sous contrat', 'Flotte'];
                $yesNo = ['Oui', 'Non'];

                // ── Feuille cachée "Referentiels" pour les listes longues ──
                $refSheet = $spreadsheet->createSheet();
                $refSheet->setTitle('Referentiels');

                // Colonnes A-D : listes simples (marques, structures, assurances, categories)
                $refColumns = [
                    'A' => ['header' => 'Marques', 'data' => $brands],
                    'B' => ['header' => 'Structures', 'data' => $structures],
                    'C' => ['header' => 'Assurances', 'data' => $insurances],
                    'D' => ['header' => 'Categories', 'data' => $categories],
                ];

                foreach ($refColumns as $col => $info) {
                    $refSheet->setCellValue("{$col}1", $info['header']);
                    foreach ($info['data'] as $i => $value) {
                        $refSheet->setCellValue("{$col}" . ($i + 2), $value);
                    }
                }

                // Colonnes E+ : modèles par marque (pour dropdown dépendant)
                $brandColIndex = 5; // Commence à la colonne E (1-based = 5)
                foreach ($brandsWithModels as $brand) {
                    $brandModels = $brand->vehicleModels->pluck('name')->toArray();
                    if (empty($brandModels)) {
                        continue;
                    }

                    $colLetter = Coordinate::stringFromColumnIndex($brandColIndex);

                    // Écrire le nom de la marque en ligne 1 (header)
                    $refSheet->setCellValue("{$colLetter}1", $brand->name);

                    // Écrire les modèles à partir de la ligne 2
                    foreach ($brandModels as $i => $modelName) {
                        $refSheet->setCellValue("{$colLetter}" . ($i + 2), $modelName);
                    }

                    // Créer un Named Range pour cette marque
                    $sanitizedName = $this->sanitizeName($brand->name);
                    $lastModelRow = count($brandModels) + 1;

                    $namedRange = new NamedRange(
                        $sanitizedName,
                        $refSheet,
                        "\${$colLetter}\$2:\${$colLetter}\${$lastModelRow}"
                    );
                    $spreadsheet->addNamedRange($namedRange);

                    $brandColIndex++;
                }

                $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                // ── Dropdowns inline (listes courtes ≤ 255 chars) ──
                $inlineDropdowns = [
                    'G' => $colors,
                    'I' => $fuelTypes,
                    'J' => $transmissions,
                    'N' => $statuses,
                    'R' => $contractTypes,
                    'T' => $yesNo,
                ];

                foreach ($inlineDropdowns as $col => $values) {
                    $validation = new DataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setFormula1('"' . implode(',', $values) . '"');
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setErrorStyle(DataValidation::STYLE_STOP);
                    $validation->setErrorTitle('Valeur invalide');
                    $validation->setError('Veuillez selectionner une valeur dans la liste.');

                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->getCell("{$col}{$row}")->setDataValidation(clone $validation);
                    }
                }

                // ── Dropdowns via feuille cachée (listes longues/dynamiques) ──
                $refDropdowns = [
                    'D' => ['col' => 'D', 'count' => count($categories)],   // categorie
                    'E' => ['col' => 'A', 'count' => count($brands)],       // marque
                    'O' => ['col' => 'B', 'count' => count($structures)],   // structure
                    'U' => ['col' => 'C', 'count' => count($insurances)],   // compagnie_assurance
                ];

                foreach ($refDropdowns as $templateCol => $ref) {
                    if ($ref['count'] === 0) {
                        continue;
                    }

                    $lastRow = $ref['count'] + 1;
                    $formula = "Referentiels!\${$ref['col']}\$2:\${$ref['col']}\${$lastRow}";

                    $validation = new DataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setFormula1($formula);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setErrorStyle(DataValidation::STYLE_STOP);
                    $validation->setErrorTitle('Valeur invalide');
                    $validation->setError('Veuillez selectionner une valeur dans la liste.');

                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->getCell("{$templateCol}{$row}")->setDataValidation(clone $validation);
                    }
                }

                // ── Colonne F (modele) : dropdown dépendant de la marque (col E) ──
                // Utilise INDIRECT() qui résout le nom de la marque en Named Range
                // Ex: si E2="Yamaha" → INDIRECT("Yamaha") → liste des modèles Yamaha
                for ($row = 2; $row <= $maxRow; $row++) {
                    $validation = new DataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setFormula1('INDIRECT(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(E' . $row . '," ","_"),"-","_"),".","_"))');
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setShowErrorMessage(false); // Pas d'erreur si marque pas encore choisie
                    $sheet->getCell("F{$row}")->setDataValidation($validation);
                }

                // Re-focus on the main sheet
                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }
}
