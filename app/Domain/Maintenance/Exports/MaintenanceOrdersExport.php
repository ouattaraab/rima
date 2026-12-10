<?php

namespace App\Domain\Maintenance\Exports;

use App\Domain\Maintenance\Models\MaintenanceOrder;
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

class MaintenanceOrdersExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithEvents, WithColumnWidths
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query(): Builder
    {
        $query = MaintenanceOrder::with(['vehicle', 'garage', 'creator', 'assignee', 'reporter']);

        if (!empty($this->filters['status'])) {
            $query->where('maintenance_orders.status', $this->filters['status']);
        }

        if (!empty($this->filters['type'])) {
            $query->where('type', $this->filters['type']);
        }

        if (!empty($this->filters['category'])) {
            $query->where('category', $this->filters['category']);
        }

        if (!empty($this->filters['priority'])) {
            $query->where('priority', $this->filters['priority']);
        }

        if (!empty($this->filters['garage_id'])) {
            $query->where('garage_id', $this->filters['garage_id']);
        }

        if (!empty($this->filters['vehicle_id'])) {
            $query->where('vehicle_id', $this->filters['vehicle_id']);
        }

        if (!empty($this->filters['from'])) {
            $query->where('entry_date', '>=', $this->filters['from']);
        }

        if (!empty($this->filters['to'])) {
            $query->where('entry_date', '<=', $this->filters['to']);
        }

        return $query->orderByDesc('entry_date');
    }

    public function headings(): array
    {
        return [
            'Reference',
            'Immatriculation',
            'Marque / Modele',
            'Type',
            'Categorie',
            'Priorite',
            'Statut',
            'Garage',
            'Date entree',
            'Date fin estimee',
            'Date fin reelle',
            'Duree (jours)',
            'Cout main d\'oeuvre (FCFA)',
            'Cout pieces (FCFA)',
            'Cout total (FCFA)',
            'Kilometrage entree',
            'Description',
            'Signale par',
            'Assigne a',
            'Saisi par',
            'Notes',
        ];
    }

    public function map($order): array
    {
        return [
            $order->reference ?? '-',
            $order->vehicle->registration_number ?? '-',
            ($order->vehicle->brand ?? '') . ' ' . ($order->vehicle->model ?? ''),
            $order->type_label,
            $order->category_label,
            $order->priority_label,
            $order->status_label,
            $order->garage->name ?? '-',
            $order->entry_date?->format('d/m/Y'),
            $order->estimated_completion?->format('d/m/Y') ?? '-',
            $order->actual_completion?->format('d/m/Y') ?? '-',
            $order->duration_days,
            $order->labor_cost ? number_format($order->labor_cost, 0, ',', ' ') : '-',
            $order->parts_cost ? number_format($order->parts_cost, 0, ',', ' ') : '-',
            $order->actual_cost ? number_format($order->actual_cost, 0, ',', ' ') : '-',
            $order->mileage_at_entry ? number_format($order->mileage_at_entry, 0, ',', ' ') : '-',
            $order->description ?? '',
            $order->reporter->name ?? '-',
            $order->assignee->name ?? '-',
            $order->creator->name ?? '-',
            $order->notes ?? '',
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
            'A' => 16, 'B' => 16, 'C' => 22, 'D' => 14, 'E' => 16,
            'F' => 12, 'G' => 14, 'H' => 20, 'I' => 14, 'J' => 16,
            'K' => 16, 'L' => 12, 'M' => 18, 'N' => 18, 'O' => 18,
            'P' => 14, 'Q' => 30, 'R' => 16, 'S' => 16, 'T' => 16,
            'U' => 30,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'U';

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
