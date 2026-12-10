<?php

namespace App\Domain\Fuel\Imports;

use App\Domain\Fuel\Models\FuelRecord;
use App\Domain\Fuel\Models\FuelImport;
use App\Domain\Referential\Models\FuelType;
use App\Domain\Vehicle\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class FuelRecordsImport extends DefaultValueBinder implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithCustomValueBinder
{
    public int $imported = 0;
    public int $skipped = 0;
    public array $errors = [];

    private string $userId;
    private ?string $importId;
    private ?string $sourceName;
    private array $fuelTypeLookup;
    private array $vehicleLookup;

    public function __construct(string $userId, ?string $importId = null, ?string $sourceName = null)
    {
        $this->userId = $userId;
        $this->importId = $importId;
        $this->sourceName = $sourceName;

        // Pré-charger les lookups
        $this->fuelTypeLookup = FuelType::pluck('id', 'name')->toArray();
        $this->vehicleLookup = Vehicle::pluck('id', 'registration_number')->toArray();
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && preg_match('#^\d{1,2}[/\-]\d{1,2}[/\-]\d{4}$#', $value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $row = $row->toArray();
            $lineRef = trim($row['immatriculation'] ?? 'Ligne ' . ($index + 2));

            try {
                $this->processRow($row, $lineRef);
            } catch (\Exception $e) {
                $this->errors[] = "[{$lineRef}]: {$e->getMessage()}";
                Log::warning('FuelImport row failed', ['ref' => $lineRef, 'error' => $e->getMessage()]);
                $this->skipped++;
            }
        }
    }

    private function processRow(array $row, string $lineRef): void
    {
        $registration = trim($row['immatriculation'] ?? '');

        if (empty($registration)) {
            $this->skipped++;
            $this->errors[] = "[{$lineRef}]: Immatriculation manquante.";
            return;
        }

        // Lookup véhicule
        $vehicleId = $this->vehicleLookup[$registration] ?? null;
        if (!$vehicleId) {
            $this->skipped++;
            $this->errors[] = "[{$lineRef}]: Véhicule '{$registration}' introuvable.";
            return;
        }

        // Date du plein
        $fillDate = $this->parseDate($row['date_plein'] ?? $row['date'] ?? null);
        if (!$fillDate) {
            $this->skipped++;
            $this->errors[] = "[{$lineRef}]: Date invalide ou manquante.";
            return;
        }

        // Type carburant
        $fuelTypeName = trim($row['type_carburant'] ?? $row['carburant'] ?? 'Gasoil');
        $fuelTypeId = $this->fuelTypeLookup[$fuelTypeName] ?? $this->fuelTypeLookup['Gasoil'] ?? null;

        if (!$fuelTypeId) {
            $this->skipped++;
            $this->errors[] = "[{$lineRef}]: Type carburant '{$fuelTypeName}' introuvable.";
            return;
        }

        // Source
        $source = $this->normalizeSource(trim($row['source'] ?? 'station_externe'));

        // Quantité
        $quantity = $this->parseNumber($row['quantite_litres'] ?? $row['quantite'] ?? 0);
        if ($quantity <= 0) {
            $this->skipped++;
            $this->errors[] = "[{$lineRef}]: Quantité invalide.";
            return;
        }

        $unitPrice = $this->parseNumber($row['prix_unitaire'] ?? 0);
        $totalCost = $this->parseNumber($row['montant_total'] ?? $row['montant'] ?? 0);

        // Auto-calcul si manquant
        if ($totalCost <= 0 && $unitPrice > 0) {
            $totalCost = $quantity * $unitPrice;
        }
        if ($unitPrice <= 0 && $totalCost > 0) {
            $unitPrice = $totalCost / $quantity;
        }

        $now = now();

        DB::table('fuel_records')->insert([
            'id' => Str::uuid()->toString(),
            'vehicle_id' => $vehicleId,
            'driver_id' => null,
            'fuel_type_id' => $fuelTypeId,
            'source' => $source,
            'quantity_liters' => $quantity,
            'unit_price' => round($unitPrice, 2),
            'total_cost' => round($totalCost, 2),
            'mileage_at_fill' => $this->parseInteger($row['kilometrage'] ?? $row['km'] ?? null),
            'fill_date' => $fillDate,
            'station_name' => trim($row['station'] ?? '') ?: null,
            'card_number' => trim($row['numero_carte'] ?? '') ?: null,
            'bon_number' => trim($row['numero_bon'] ?? '') ?: null,
            'receipt_photo' => null,
            'notes' => trim($row['notes'] ?? $row['observations'] ?? '') ?: null,
            'status' => 'draft',
            'validated_by' => null,
            'validated_at' => null,
            'rejection_reason' => null,
            'rejection_comment' => null,
            'created_by' => $this->userId,
            'import_id' => $this->importId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->imported++;
    }

    private function parseDate(mixed $value): ?string
    {
        if (empty($value)) return null;
        if ($value instanceof \DateTimeInterface) return Carbon::instance($value)->format('Y-m-d');
        if (is_numeric($value)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((int) $value)->format('Y-m-d');
        }
        $value = trim((string) $value);
        if (empty($value)) return null;
        if (preg_match('#^(\d{1,2})[/\-](\d{1,2})[/\-](\d{4})$#', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $value)) return $value;
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception) {
            return null;
        }
    }

    private function parseNumber(mixed $value): float
    {
        if (is_numeric($value)) return (float) $value;
        $value = str_replace([' ', "\u{a0}"], '', (string) $value);
        $value = str_replace(',', '.', $value);
        return is_numeric($value) ? (float) $value : 0;
    }

    private function parseInteger(mixed $value): ?int
    {
        if (empty($value)) return null;
        $num = $this->parseNumber($value);
        return $num > 0 ? (int) $num : null;
    }

    private function normalizeSource(string $source): string
    {
        $map = [
            'station interne' => 'station_interne',
            'station externe' => 'station_externe',
            'carte carburant' => 'carte_carburant',
            'carte' => 'carte_carburant',
            'cuve' => 'cuve',
            'bon carburant' => 'bon_carburant',
            'bon' => 'bon_carburant',
        ];

        $normalized = strtolower(trim($source));
        return $map[$normalized] ?? (in_array($source, array_keys(FuelRecord::SOURCES)) ? $source : 'station_externe');
    }
}
