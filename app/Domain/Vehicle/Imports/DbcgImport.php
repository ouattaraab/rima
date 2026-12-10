<?php

namespace App\Domain\Vehicle\Imports;

use App\Domain\Vehicle\Imports\Concerns\HumanizesImportErrors;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Carbon\Carbon;

/**
 * Import des données DBCG depuis Excel.
 *
 * Clé primaire: immatriculation (registration_number) -> UPDATE les véhicules existants.
 * Aucun véhicule n'est créé, aucune donnée métier (brand/model/chassis) n'est modifiée.
 *
 * Colonnes DBCG (toutes optionnelles sauf immatriculation):
 *  - immatriculation        (obligatoire)
 *  - code_immo_dbcg         (7 chiffres)
 *  - code_equipement        (max 8 caractères alphanumériques)
 *  - date_debut_contrat     (dd/mm/yyyy)
 *  - date_mise_disposition  (dd/mm/yyyy)
 */
class DbcgImport extends DefaultValueBinder implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithCustomValueBinder
{
    use HumanizesImportErrors;

    public int $updated = 0;
    public int $skipped = 0;
    public array $errors = [];
    public array $notFound = [];

    public function __construct(private string $userId) {}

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
        foreach ($rows as $row) {
            $row = $row->toArray();
            $ref = trim((string) ($row['immatriculation'] ?? '???'));

            try {
                $this->processRow($row);
            } catch (\Exception $e) {
                $userMsg = $this->humanizeError($e);
                $this->errors[] = "Ligne [{$ref}]: {$userMsg}";
                Log::warning('DbcgImport row failed', ['ref' => $ref, 'user_msg' => $userMsg, 'raw_error' => $e->getMessage()]);
                $this->skipped++;
            }
        }
    }

    private function getField(array $row, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== '' && $row[$key] !== null) {
                return trim((string) $row[$key]);
            }
        }
        return $default;
    }

    private function processRow(array $row): void
    {
        $registrationNumber = trim((string) ($row['immatriculation'] ?? ''));

        if (empty($registrationNumber)) {
            $this->skipped++;
            return;
        }

        // Lookup : immatriculation definitive en priorite, puis immat provisoire si non trouve
        $vehicle = Vehicle::where('registration_number', $registrationNumber)
            ->orWhere('temporary_registration', $registrationNumber)
            ->first();

        if (!$vehicle) {
            $this->skipped++;
            $this->notFound[] = $registrationNumber;
            return;
        }

        $updates = [];

        $codeImmoDbcg = $this->getField($row, ['code_immo_dbcg', 'code_immobilisation_dbcg', 'code_immo']);
        if ($codeImmoDbcg !== null) {
            if (!preg_match('/^[A-Za-z0-9\-]{1,13}$/', $codeImmoDbcg)) {
                throw new \Exception("code_immo_dbcg invalide (max 13 caracteres alphanumeriques, tirets autorises): '{$codeImmoDbcg}'");
            }
            $updates['code_immo_dbcg'] = $codeImmoDbcg;
        }

        $codeEquipement = $this->getField($row, ['code_equipement', 'code_equip']);
        if ($codeEquipement !== null) {
            if (!preg_match('/^[A-Za-z0-9]{1,8}$/', $codeEquipement)) {
                throw new \Exception("code_equipement invalide (max 8 alphanumériques): '{$codeEquipement}'");
            }
            $updates['code_equipement'] = $codeEquipement;
        }

        $contractStartDate = $this->parseDate($this->getField($row, ['date_debut_contrat', 'debut_contrat', 'contract_start_date']));
        if ($contractStartDate !== null) {
            $updates['contract_start_date'] = $contractStartDate;
        }

        $provisionDate = $this->parseDate($this->getField($row, ['date_mise_disposition', 'date_mise_a_disposition', 'provision_date']));
        if ($provisionDate !== null) {
            $updates['provision_date'] = $provisionDate;
        }

        if (empty($updates)) {
            $this->skipped++;
            return;
        }

        $updates['updated_at'] = now();

        DB::table('vehicles')->where('id', $vehicle->id)->update($updates);

        $this->updated++;
    }

    private function parseDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }
        if (is_numeric($value)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((int) $value)->format('Y-m-d');
        }
        $value = trim((string) $value);
        if (empty($value)) {
            return null;
        }
        if (preg_match('#^(\d{1,2})[/\-](\d{1,2})[/\-](\d{4})$#', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $value)) {
            return $value;
        }
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}
