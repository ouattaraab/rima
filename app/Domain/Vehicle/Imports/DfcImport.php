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
 * Import des données DFC depuis Excel.
 *
 * Clé primaire: immatriculation (registration_number) -> UPDATE les véhicules existants.
 * Aucun véhicule n'est créé, aucune donnée métier (brand/model/chassis) n'est modifiée.
 *
 * Colonnes DFC (toutes optionnelles sauf immatriculation):
 *  - immatriculation         (obligatoire)
 *  - code_immo_dfc           (7 chiffres)
 *  - mode_financement        (Leasing | Direct)
 *  - banque                  (si Leasing)
 *  - numero_contrat
 *  - date_debut_prelevement  (dd/mm/yyyy)
 *  - date_fin_prelevement
 *  - montant_prelevement     (décimal)
 *  - duree_prelevement_mois  (12 | 24 | 36 | 48 | 60)
 */
class DfcImport extends DefaultValueBinder implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithCustomValueBinder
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
                Log::warning('DfcImport row failed', ['ref' => $ref, 'user_msg' => $userMsg, 'raw_error' => $e->getMessage()]);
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

        // Collecte des valeurs (seules les colonnes renseignées sont mises à jour)
        $updates = [];

        $codeImmoDfc = $this->getField($row, ['code_immo_dfc', 'code_immobilisation_dfc', 'code_immo']);
        if ($codeImmoDfc !== null) {
            if (!preg_match('/^[0-9]{1,7}$/', $codeImmoDfc)) {
                throw new \Exception("code_immo_dfc invalide (max 7 chiffres): '{$codeImmoDfc}'");
            }
            $updates['code_immo_dfc'] = $codeImmoDfc;
        }

        $financingMode = $this->getField($row, ['mode_financement', 'financing_mode']);
        if ($financingMode !== null) {
            $updates['financing_mode'] = $this->validEnum($financingMode, ['Leasing', 'Direct'], null)
                ?: throw new \Exception("mode_financement doit être 'Leasing' ou 'Direct': '{$financingMode}'");
        }

        $bankName = $this->getField($row, ['banque', 'bank_name', 'nom_banque']);
        if ($bankName !== null) {
            $updates['bank_name'] = $bankName;
        }

        $contractNumber = $this->getField($row, ['numero_contrat', 'n_contrat', 'contract_number']);
        if ($contractNumber !== null) {
            $updates['contract_number'] = $contractNumber;
        }

        $startDate = $this->parseDate($this->getField($row, ['date_debut_prelevement', 'debut_prelevement', 'withdrawal_start_date']));
        if ($startDate !== null) {
            $updates['withdrawal_start_date'] = $startDate;
        }

        $endDate = $this->parseDate($this->getField($row, ['date_fin_prelevement', 'fin_prelevement', 'withdrawal_end_date']));
        if ($endDate !== null) {
            $updates['withdrawal_end_date'] = $endDate;
        }

        $amount = $this->getField($row, ['montant_prelevement', 'montant', 'withdrawal_amount']);
        if ($amount !== null) {
            $clean = str_replace([' ', ','], ['', '.'], $amount);
            if (!is_numeric($clean)) {
                throw new \Exception("montant_prelevement invalide: '{$amount}'");
            }
            $updates['withdrawal_amount'] = (float) $clean;
        }

        $duration = $this->getField($row, ['duree_prelevement_mois', 'duree_mois', 'withdrawal_duration_months']);
        if ($duration !== null) {
            $d = (int) $duration;
            if (!in_array($d, [12, 24, 36, 48, 60], true)) {
                throw new \Exception("duree_prelevement_mois doit être 12, 24, 36, 48 ou 60: '{$duration}'");
            }
            $updates['withdrawal_duration_months'] = $d;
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

    private function validEnum(string $value, array $allowed, ?string $default): ?string
    {
        $value = trim($value);
        return in_array($value, $allowed, true) ? $value : $default;
    }
}
