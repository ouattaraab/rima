<?php

namespace App\Domain\Fuel\Exports;

use App\Domain\Fuel\Models\FuelRecord;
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

class FuelRecordsExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithEvents, WithColumnWidths
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query(): Builder
    {
        $query = FuelRecord::with(['vehicle', 'fuelType', 'creator', 'validator']);

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['source'])) {
            $query->where('source', $this->filters['source']);
        }

        if (!empty($this->filters['vehicle_id'])) {
            $query->where('vehicle_id', $this->filters['vehicle_id']);
        }

        if (!empty($this->filters['from'])) {
            $query->where('fill_date', '>=', $this->filters['from']);
        }

        if (!empty($this->filters['to'])) {
            $query->where('fill_date', '<=', $this->filters['to']);
        }

        if (!empty($this->filters['fuel_type_id'])) {
            $query->where('fuel_type_id', $this->filters['fuel_type_id']);
        }

        return $query->orderByDesc('fill_date');
    }

    public function headings(): array
    {
        return [
            'Immatriculation',
            'Marque / Modèle',
            'Date du plein',
            'Type carburant',
            'Source',
            'Quantité (L)',
            'Prix unitaire (FCFA)',
            'Montant total (FCFA)',
            'Kilométrage',
            'Station',
            'N° Carte',
            'N° Bon',
            'Statut',
            'Saisi par',
            'Validé par',
            'Notes',
        ];
    }

    public function map($record): array
    {
        return [
            $record->vehicle->registration_number ?? '-',
            ($record->vehicle->brand ?? '') . ' ' . ($record->vehicle->model ?? ''),
            $record->fill_date?->format('d/m/Y'),
            $record->fuelType->name ?? '-',
            $record->source_label,
            number_format($record->quantity_liters, 2, ',', ' '),
            number_format($record->unit_price, 0, ',', ' '),
            number_format($record->total_cost, 0, ',', ' '),
            $record->mileage_at_fill ? number_format($record->mileage_at_fill, 0, ',', ' ') : '-',
            $record->station_name ?? '-',
            $record->card_number ?? '-',
            $record->bon_number ?? '-',
            $record->status_label,
            $record->creator->name ?? '-',
            $record->validator->name ?? '-',
            $record->notes ?? '',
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
            'A' => 16, 'B' => 22, 'C' => 14, 'D' => 14, 'E' => 16,
            'F' => 14, 'G' => 16, 'H' => 18, 'I' => 14, 'J' => 18,
            'K' => 14, 'L' => 14, 'M' => 12, 'N' => 16, 'O' => 16, 'P' => 30,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'P';

                // Bordures sur tout le tableau
                $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D5D8DC'],
                        ],
                    ],
                ]);

                // Lignes alternées
                for ($i = 2; $i <= $lastRow; $i++) {
                    if ($i % 2 === 0) {
                        $sheet->getStyle("A{$i}:{$lastCol}{$i}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                        ]);
                    }
                }

                // Figer la 1ère ligne
                $sheet->freezePane('A2');

                // Auto-filter
                $sheet->setAutoFilter("A1:{$lastCol}1");
            },
        ];
    }
}
