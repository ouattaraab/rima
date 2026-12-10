<?php

namespace App\Domain\Compliance\Exports;

use App\Domain\Compliance\Models\Violation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ViolationsExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithEvents, WithColumnWidths
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query(): Builder
    {
        $query = Violation::with(['vehicle', 'driver', 'creator']);

        if (!empty($this->filters['type'])) {
            $query->where('violations.type', $this->filters['type']);
        }

        if (!empty($this->filters['payment_status'])) {
            $query->where('violations.payment_status', $this->filters['payment_status']);
        }

        if (!empty($this->filters['status'])) {
            $query->where('violations.status', $this->filters['status']);
        }

        if (!empty($this->filters['from'])) {
            $query->where('violations.violation_date', '>=', $this->filters['from']);
        }

        if (!empty($this->filters['to'])) {
            $query->where('violations.violation_date', '<=', $this->filters['to']);
        }

        if (!empty($this->filters['vehicle_id'])) {
            $query->where('violations.vehicle_id', $this->filters['vehicle_id']);
        }

        return $query->orderByDesc('violations.violation_date');
    }

    public function headings(): array
    {
        return [
            'Ref',
            'Date',
            'Vehicule',
            'Conducteur',
            'Type',
            'Lieu',
            'Montant (FCFA)',
            'Paye (FCFA)',
            'Statut paiement',
            'Statut',
            'Date limite',
        ];
    }

    public function map($violation): array
    {
        return [
            $violation->reference ?? '-',
            $violation->violation_date?->format('d/m/Y'),
            $violation->vehicle->registration_number ?? '-',
            $violation->driver->name ?? '-',
            $violation->type_label,
            $violation->location ?? '-',
            $violation->fine_amount ? number_format($violation->fine_amount, 0, ',', ' ') : '-',
            $violation->paid_amount ? number_format($violation->paid_amount, 0, ',', ' ') : '0',
            Violation::PAYMENT_STATUSES[$violation->payment_status] ?? $violation->payment_status,
            Violation::STATUSES[$violation->status] ?? $violation->status,
            $violation->due_date?->format('d/m/Y') ?? '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4F72']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 16, 'B' => 14, 'C' => 18, 'D' => 20, 'E' => 22,
            'F' => 20, 'G' => 16, 'H' => 16, 'I' => 16, 'J' => 14,
            'K' => 14,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'K';

                // Bordures sur tout le tableau
                $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D5D8DC'],
                        ],
                    ],
                ]);

                // Lignes alternees
                for ($i = 2; $i <= $lastRow; $i++) {
                    if ($i % 2 === 0) {
                        $sheet->getStyle("A{$i}:{$lastCol}{$i}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                        ]);
                    }
                }

                // Figer la 1ere ligne
                $sheet->freezePane('A2');

                // Auto-filter
                $sheet->setAutoFilter("A1:{$lastCol}1");
            },
        ];
    }
}
