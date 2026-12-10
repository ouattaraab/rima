<?php

namespace App\Domain\Vehicle\Imports;

use App\Domain\Referential\Models\Structure;
use App\Domain\Vehicle\Imports\Concerns\HumanizesImportErrors;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * Import d'autos (tous types sauf Moto) depuis Excel.
 *
 * Clef d'unicite: registration_number ou chassis_number (rejet si deja present).
 * Cree de nouveaux vehicules avec form_status = 'synchronized', data_origin = 'import'.
 *
 * Difference avec MotosImport :
 *  - vehicle_type est selectionnable (Voiture, SUV, Pick-up, Camion, ...) au lieu de force a 'Moto'
 *  - places sans cap de 2
 *  - technical_inspection_date est traite (les autos passent au controle technique)
 *  - cylindree optionnelle
 */
class AutosImport extends DefaultValueBinder implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithCustomValueBinder
{
    use HumanizesImportErrors;

    public int $imported = 0;
    public int $skipped = 0;
    public array $errors = [];
    public array $duplicates = [];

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
            $ref = trim($row['immatriculation'] ?? $row['n_chassis'] ?? '???');

            try {
                $this->processRow($row);
            } catch (\Exception $e) {
                $userMsg = $this->humanizeError($e);
                $this->errors[] = "Ligne [{$ref}]: {$userMsg}";
                Log::warning('AutosImport row failed', [
                    'ref' => $ref,
                    'user_msg' => $userMsg,
                    'raw_error' => $e->getMessage(),
                ]);
                $this->skipped++;
            }
        }
    }

    private function getField(array $row, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            if (!empty($row[$key])) return trim((string) $row[$key]);
        }
        return $default;
    }

    private function processRow(array $row): void
    {
        $registrationNumber = trim($row['immatriculation'] ?? '');
        $chassisNumber = $this->getField($row, ['n_chassis', 'chassis', 'n_de_chassis'], '');

        if (empty($registrationNumber) && empty($chassisNumber)) {
            $this->skipped++;
            return;
        }

        $duplicateReasons = [];
        $ref = $registrationNumber ?: $chassisNumber;

        if (!empty($registrationNumber) && Vehicle::where('registration_number', $registrationNumber)->exists()) {
            $duplicateReasons[] = "immatriculation '{$registrationNumber}' deja existante";
        }
        if (!empty($chassisNumber) && Vehicle::where('chassis_number', $chassisNumber)->exists()) {
            $duplicateReasons[] = "chassis '{$chassisNumber}' deja existant";
        }

        if (!empty($duplicateReasons)) {
            $this->skipped++;
            $this->duplicates[] = "[{$ref}]: " . implode(', ', $duplicateReasons);
            return;
        }

        $now = now();

        // Le type DB est toujours 'Auto' pour cet import (colonne ENUM Auto|Moto)
        // La valeur saisie par l'utilisateur (SUV, Pick-up, etc) sert de fallback pour la categorie
        $userType = $this->getField($row, ['type_vehicule', 'type']);
        if ($userType && strcasecmp($userType, 'Moto') === 0) {
            throw new \Exception("Pour les motos, utilisez l'import dedie 'Motos'.");
        }
        $vehicleType = 'Auto';
        $userCategory = trim($row['categorie'] ?? '') ?: ($userType ?: 'Voiture');

        $seats = !empty($row['places']) ? (int) $row['places'] : 5;
        if ($seats < 1) $seats = 5;
        if ($seats > 99) $seats = 99;

        $vehicleId = Str::uuid()->toString();
        $matricule = $this->getField($row, ['matricule_du_conducteur', 'matricule_conducteur', 'matricule_agent']);
        $driverLicense = $this->getField($row, ['n_permis_du_conducteur', 'permis_conducteur', 'n_permis_conducteur', 'permis']);
        $direction = $this->extractDirectionFromStructure($row['structure'] ?? '');

        DB::table('vehicles')->insert([
            'id' => $vehicleId,
            'vehicle_type' => $vehicleType,
            'category' => $userCategory,
            'brand' => trim($row['marque'] ?? '') ?: 'Inconnu',
            'model' => trim($row['modele'] ?? '') ?: 'Inconnu',
            'registration_number' => $registrationNumber ?: null,
            'temporary_registration' => !empty($row['immatriculation_provisoire']) ? trim($row['immatriculation_provisoire']) : null,
            'chassis_number' => $chassisNumber ?: null,
            'chassis_readable' => true,
            'engine_displacement' => !empty($row['cylindree']) ? (int) $row['cylindree'] : null,
            'color' => trim($row['couleur'] ?? '') ?: 'Autre',
            'fuel_type' => $this->validEnum($row['carburant'] ?? '', ['Essence', 'Gasoil', 'Hybride', 'Electrique'], 'Essence'),
            'transmission' => !empty($row['transmission']) ? $this->validEnum($row['transmission'], ['Automatique', 'Manuelle'], null) : null,
            'seats_count' => $seats,
            'load_capacity' => !empty($row['charge_utile']) ? (int) $row['charge_utile'] : null,
            'has_roll_bars' => $this->parseYesNo($this->getField($row, ['arceaux', 'arceau', 'roll_bars'])),
            'mileage' => !empty($row['kilometrage']) ? max((int) $row['kilometrage'], 1) : 1,
            // Lot 9 F02 : statuts CDC. Legacy Reforme/Cede remappes automatiquement par le hook booted() du modele Vehicle.
            'status' => $this->validEnum($row['statut'] ?? '', ['En service', 'En reparation', 'En sortie', 'Sorti', 'Annule', 'Reforme', 'Cede'], 'En service'),
            'structure_ci' => $this->extractStructureCode($row['structure'] ?? ''),
            'special_equipment' => !empty($row['equipements_speciaux']) ? trim($row['equipements_speciaux']) : null,
            'commissioning_date' => $this->parseDate($this->getField($row, ['date_de_mise_en_circulation', 'date_mise_en_circulation'])) ?: $now->toDateString(),
            'contract_type' => $this->validEnum($this->getField($row, ['type_de_contrat', 'type_contrat'], ''), ['Sous contrat', 'Flotte'], 'Flotte'),
            'technical_inspection_date' => $this->parseDate($this->getField($row, ['date_controle_technique', 'date_visite_technique', 'date_ct'])),
            'is_insured' => strtolower($this->getField($row, ['assure'], '')) === 'oui',
            'insurance_company' => $this->getField($row, ['compagnie_dassurance', 'compagnie_assurance']),
            'policy_number' => $this->getField($row, ['n_de_police_dassurance', 'numero_police', 'n_police_dassurance']),
            'insurance_start_date' => $this->parseDate($this->getField($row, ['debut_assurance'])),
            'insurance_end_date' => $this->parseDate($this->getField($row, ['fin_assurance'])),
            'user_matricule' => $matricule,
            'user_driver_license' => $driverLicense,
            'user_direction' => $direction,
            'form_status' => 'synchronized',
            'data_origin' => 'import',
            'collected_by' => $this->userId,
            'collected_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Cree conducteur principal + beneficiaire principal si matricule renseigne
        if (!empty($matricule)) {
            $matriculeNorm = strtoupper(substr(trim($matricule), 0, 7));

            DB::table('vehicle_drivers')->insert([
                'id' => Str::uuid()->toString(),
                'vehicle_id' => $vehicleId,
                'direction' => $direction ?? '',
                'matricule' => $matriculeNorm,
                'driver_license' => $driverLicense ?? '',
                'is_primary' => true,
                'position' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Beneficiaire : init = conducteur principal (Demande #10)
            DB::table('vehicle_beneficiaries')->insert([
                'id' => Str::uuid()->toString(),
                'vehicle_id' => $vehicleId,
                'direction' => $direction ?? '',
                'matricule' => $matriculeNorm,
                'driver_license' => $driverLicense ?? '',
                'is_primary' => true,
                'position' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->imported++;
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
        return in_array($value, $allowed) ? $value : $default;
    }

    /**
     * Parse Oui/Non/Yes/No/1/0/true/false -> bool|null.
     */
    private function parseYesNo(?string $value): ?bool
    {
        if ($value === null || $value === '') return null;
        $v = strtolower(trim($value));
        if (in_array($v, ['oui', 'yes', 'y', 'o', '1', 'true', 'vrai'], true)) return true;
        if (in_array($v, ['non', 'no', 'n', '0', 'false', 'faux'], true)) return false;
        return null;
    }

    private function extractStructureCode(string $value): ?string
    {
        $value = trim($value);
        if (empty($value)) {
            return null;
        }
        if (str_contains($value, '-')) {
            return trim(explode('-', $value, 2)[0]);
        }
        return $value;
    }

    private function extractDirectionFromStructure(string $value): ?string
    {
        $structureCode = $this->extractStructureCode($value);
        if (empty($structureCode)) {
            return null;
        }
        $structure = Structure::where('code', $structureCode)->first();
        if ($structure && !empty($structure->direction)) {
            return $structure->direction;
        }
        return null;
    }

}
