<?php

namespace App\Domain\Incorporation\Exports;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * F01 - Export Excel du programme budgetaire (CDC p.23 "Liste des vehicules
 * avec toutes les informations disponibles en format Excel").
 */
class ProgramExport implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles
{
    public function __construct(protected Program $program)
    {
    }

    public function title(): string
    {
        return "Programme {$this->program->exercise_year}";
    }

    public function query(): Builder
    {
        return ProgramLine::query()
            ->where('program_id', $this->program->id)
            ->with(['replacedVehicle:id,chassis_number,registration_number,code_equipement'])
            ->orderBy('structure_code')
            ->orderBy('equipment_code');
    }

    public function headings(): array
    {
        return [
            'Exercice',
            'Code equipement',
            'Code provisoire',
            'Code immo DBCG',
            'Nature',
            'Categorie',
            'Type contrat',
            'Type besoin',
            'Direction/Structure',
            'CI',
            'Beneficiaire (matricule)',
            'Pool',
            'Quantite',
            'Budget unitaire (FCFA)',
            'Enveloppe (FCFA)',
            'Modele budgete',
            'Vehicule remplace (chassis)',
            'Vehicule remplace (immat.)',
            'Mode financement previsionnel',
            'Date livraison souhaitee',
            'Trimestre',
            'Statut ligne',
            'Validation DCGFL requise',
            'Date validation DCGFL',
            'Derogation documentee',
            'Note derogation',
            'Observations',
            'Anomalies import',
            'Ligne fichier import',
            'Cree le',
        ];
    }

    public function map($line): array
    {
        $quantity = (int) ($line->quantity ?? 1);
        $unit = (float) ($line->unit_budget ?? 0);

        return [
            $this->program->exercise_year,
            $line->equipment_code,
            $line->equipment_code_provisional ? 'Oui' : 'Non',
            $line->dbcg_immo_code,
            $line->nature,
            $line->category_code,
            $line->contract_type,
            $line->need_type,
            $line->structure_code,
            $line->ci,
            $line->beneficiary_matricule,
            $line->beneficiary_pool ? 'Oui' : 'Non',
            $quantity,
            $unit,
            $quantity * $unit,
            $line->budgeted_model_code,
            optional($line->replacedVehicle)->chassis_number,
            optional($line->replacedVehicle)->registration_number,
            $line->prevision_financing,
            optional($line->desired_delivery_date)->format('Y-m-d'),
            $line->quarter ? 'T' . $line->quarter : null,
            $line->status,
            $line->requires_dcgfl_validation ? 'Oui' : 'Non',
            optional($line->dcgfl_validation_date)->format('Y-m-d H:i'),
            $line->anomaly_documented ? 'Oui' : 'Non',
            $line->anomaly_documentation_note,
            $line->observations,
            is_array($line->anomaly_flags) ? implode(' | ', $line->anomaly_flags) : null,
            $line->import_row_number,
            optional($line->created_at)->format('Y-m-d H:i'),
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10, 'B' => 16, 'C' => 10, 'D' => 14, 'E' => 10, 'F' => 14, 'G' => 12,
            'H' => 14, 'I' => 16, 'J' => 10, 'K' => 18, 'L' => 6, 'M' => 8, 'N' => 18,
            'O' => 18, 'P' => 18, 'Q' => 22, 'R' => 18, 'S' => 20, 'T' => 16, 'U' => 8,
            'V' => 14, 'W' => 10, 'X' => 20, 'Y' => 12, 'Z' => 30, 'AA' => 30, 'AB' => 30,
            'AC' => 10, 'AD' => 18,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:AD1')->getFont()->setBold(true);
        $sheet->getStyle('A1:AD1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2DB56B');
        $sheet->getStyle('A1:AD1')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:AD1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->freezePane('A2');
        return [];
    }
}
