<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Imports\ProgramBudgetImport;
use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Requests\F01\StoreProgramLineRequest;
use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Services\ReferentialResolver;
use App\Domain\Vehicle\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * F01 - Service d'import du programme budgetaire DBCG.
 *
 * Deux phases :
 *   1. preview(file) : parse + valide + retourne le compte-rendu sans ecrire en base
 *   2. commit(programData, preview) : cree le Program et ses ProgramLine dans une transaction
 *
 * Regles respectees :
 *   RG-F01-01 unicite exercice
 *   RG-F01-04 code equipement unique
 *   RG-F01-07 anomalies non bloquantes dans anomaly_flags
 *   RG-F01-11 beneficiaire exclusif (Matricule XOR Pool)
 *   RG-F01-12 code equipement provisoire
 *
 * Controles bloquants : CT-F01-01 a CT-F01-08.
 */
class ProgramImportService
{
    public const EXPECTED_COLUMNS = [
        'exercice',
        'nature',
        'categorie',
        'type_besoin',
        'type_contrat',
        'code_equipement',
        'matricule_beneficiaire',
        'direction',
        'structure',
        'ci',
        'date_livraison_souhaitee',
        'trimestre',
        'quantite',
        'budget_unitaire',
        'modele_budget_code',
        'vehicule_remplace_chassis',
        'prevision_financement',
        'observations',
    ];

    /**
     * Colonnes attendues dans le fichier (headers Excel).
     * code_equipement reste requis comme colonne mais peut etre VIDE (RG-F01-12 - provisoire).
     */
    public const REQUIRED_COLUMNS = [
        'exercice', 'nature', 'categorie', 'type_contrat',
        'code_equipement', 'direction', 'structure',
        'date_livraison_souhaitee', 'trimestre', 'quantite', 'budget_unitaire',
    ];

    /**
     * Colonnes dont la VALEUR doit etre renseignee pour chaque ligne (CT-F01-01).
     * code_equipement peut etre vide (provisoire sera genere).
     */
    protected const REQUIRED_VALUES = [
        'exercice', 'nature', 'categorie', 'type_contrat',
        'direction', 'structure',
        'date_livraison_souhaitee', 'trimestre', 'quantite', 'budget_unitaire',
    ];

    public function __construct(
        protected EquipmentCodeGenerator $codeGenerator,
    ) {
    }

    /**
     * Phase 1 : prepare un aperçu du fichier avec anomalies et erreurs bloquantes.
     *
     * @return array{
     *   headers: array,
     *   rows: array,
     *   row_count: int,
     *   valid_count: int,
     *   warning_count: int,
     *   error_count: int,
     *   blocking: bool
     * }
     */
    public function preview(UploadedFile $file, int $exerciseYear): array
    {
        $import = new ProgramBudgetImport();
        try {
            Excel::import($import, $file);
        } catch (Throwable $e) {
            return [
                'headers' => [],
                'rows' => [],
                'row_count' => 0,
                'valid_count' => 0,
                'warning_count' => 0,
                'error_count' => 1,
                'blocking' => true,
                'parse_error' => $e->getMessage(),
            ];
        }

        $rawRows = $import->raw;
        $headers = $rawRows ? array_keys(reset($rawRows)) : [];

        // CT-F01-02 colonnes obligatoires presentes
        $missing = array_diff(self::REQUIRED_COLUMNS, $headers);
        if (count($missing) > 0) {
            return [
                'headers' => $headers,
                'rows' => [],
                'row_count' => 0,
                'valid_count' => 0,
                'warning_count' => 0,
                'error_count' => count($missing),
                'blocking' => true,
                'missing_columns' => array_values($missing),
            ];
        }

        $categoriesActives = $this->activeCodes('VEH-02');
        $directionsActives = $this->activeCodes('ORG-01');
        $existingChassis = Vehicle::query()
            ->whereNotNull('chassis_number')
            ->pluck('id', 'chassis_number')
            ->toArray();
        // CT-F01-02 unicite code equipement tous exercices confondus
        $existingEquipmentCodes = ProgramLine::whereNotNull('equipment_code')->pluck('equipment_code')->toArray();

        // Durée théorique (CT-F01-08). 60 mois par défaut.
        $theoreticalMonths = 60;
        try {
            $theoreticalMonths = app(PrmResolver::class)->theoreticalUsageMonths();
        } catch (\Throwable $e) {
        }

        // CT-F01-07 : doublons "fonctionnels" (meme beneficiaire + nature + exercice)
        $existingFunctionalKeys = ProgramLine::query()
            ->join('vehicle_programs', 'vehicle_programs.id', '=', 'program_lines.program_id')
            ->where('vehicle_programs.exercise_year', $exerciseYear)
            ->selectRaw("CONCAT(COALESCE(beneficiary_matricule,''), '|', nature) as k")
            ->pluck('k')
            ->toArray();

        $seenCodesInFile = [];
        $seenMatriculesContrat = [];
        $seenFunctionalKeys = [];
        $previewRows = [];
        $validCount = 0;
        $warningCount = 0;
        $errorCount = 0;

        foreach ($rawRows as $index => $row) {
            $rowNumber = $index + 2; // ligne Excel (1 = header)
            $errors = [];
            $warnings = [];
            $normalized = $this->normalizeRow($row);

            // Exercice
            if ((int) $normalized['exercice'] !== $exerciseYear) {
                $errors[] = "exercice ({$normalized['exercice']}) ne correspond pas au programme ({$exerciseYear})";
            }

            // CT-F01-01 presence des champs obligatoires (code_equipement exclu : RG-F01-12)
            foreach (self::REQUIRED_VALUES as $required) {
                if (empty($normalized[$required])) {
                    $errors[] = "CT-F01-01 : champ obligatoire absent '{$required}'";
                }
            }

            if (!in_array($normalized['nature'], ['Vehicule', 'Moto'], true)) {
                $errors[] = "nature invalide : '{$normalized['nature']}' (attendu Vehicule ou Moto)";
            }
            if (!in_array($normalized['type_contrat'], ['Flotte', 'Contrat'], true)) {
                $errors[] = "type_contrat invalide : '{$normalized['type_contrat']}' (attendu Flotte ou Contrat) - CDC p.19";
            }

            // CT-F01-02 : format metier du code equipement (si fourni)
            if (!empty($normalized['code_equipement'])
                && !preg_match(StoreProgramLineRequest::EQUIPMENT_CODE_REGEX, $normalized['code_equipement'])) {
                $errors[] = "CT-F01-02 : format code_equipement invalide '{$normalized['code_equipement']}' (attendu AASUDAnn, ex 26SUDA01, ou moto 26SUDA01-0001)";
            }

            // Referentiels
            if ($normalized['categorie'] && !in_array($normalized['categorie'], $categoriesActives, true)) {
                $warnings[] = "categorie '{$normalized['categorie']}' inconnue dans le referentiel VEH-02 actif";
            }
            if ($normalized['direction'] && !in_array($normalized['direction'], $directionsActives, true)) {
                $warnings[] = "direction '{$normalized['direction']}' inconnue dans le referentiel ORG-01 actif";
            }

            // CT-F01-04 enrichi : date livraison dans le trimestre declare ET dans l'exercice
            if (!empty($normalized['date_livraison_souhaitee'])) {
                try {
                    $dt = new \DateTime($normalized['date_livraison_souhaitee']);
                    $year = (int) $dt->format('Y');
                    $month = (int) $dt->format('n');
                    $quarter = (int) ($normalized['trimestre'] ?? 0);
                    if ($year !== $exerciseYear) {
                        $errors[] = "CT-F01-04 : date_livraison_souhaitee ({$normalized['date_livraison_souhaitee']}) hors de l'exercice {$exerciseYear}";
                    } elseif ($quarter >= 1 && $quarter <= 4) {
                        $expectedMonths = match ($quarter) {
                            1 => [1, 2, 3],
                            2 => [4, 5, 6],
                            3 => [7, 8, 9],
                            4 => [10, 11, 12],
                            default => [],
                        };
                        if (!in_array($month, $expectedMonths, true)) {
                            $errors[] = "CT-F01-04 : la date de livraison souhaitee doit etre comprise dans le trimestre T{$quarter} de l'exercice {$exerciseYear}";
                        }
                    }
                } catch (\Throwable $e) {
                    $errors[] = "date_livraison_souhaitee invalide : '{$normalized['date_livraison_souhaitee']}'";
                }
            }

            // CT-F01-02 unicite code equipement (fichier + BDD)
            $code = $normalized['code_equipement'];
            if ($code) {
                if (isset($seenCodesInFile[$code])) {
                    $errors[] = "CT-F01-02 : doublon code_equipement '{$code}' (deja ligne {$seenCodesInFile[$code]})";
                } else {
                    $seenCodesInFile[$code] = $rowNumber;
                }
                if (in_array($code, $existingEquipmentCodes, true)) {
                    $errors[] = "CT-F01-02 : code_equipement '{$code}' deja utilise dans la base (tous exercices confondus)";
                }
            }

            if ((float) $normalized['budget_unitaire'] <= 0) {
                $errors[] = "budget_unitaire doit etre > 0";
            }

            // RG-F01-11 : beneficiaire exclusif (Matricule XOR Pool).
            //   - un matricule OU "Pool" doit etre fourni
            //   - un matricule de beneficiaire designe est unique dans l'exercice.
            $matBrut = trim((string) ($normalized['matricule_beneficiaire'] ?? ''));
            $isPool = $matBrut === '' || strcasecmp($matBrut, 'Pool') === 0;
            if (!$isPool) {
                if (isset($seenMatriculesContrat[$matBrut])) {
                    $errors[] = "matricule_beneficiaire '{$matBrut}' deja utilise ligne {$seenMatriculesContrat[$matBrut]} (RG-F01-11)";
                } else {
                    $seenMatriculesContrat[$matBrut] = $rowNumber;
                }
            }

            // CT-F01-07 doublon fonctionnel (meme beneficiaire + nature + exercice)
            if (!empty($normalized['matricule_beneficiaire'])) {
                $fkey = $normalized['matricule_beneficiaire'] . '|' . $normalized['nature'];
                if (isset($seenFunctionalKeys[$fkey])) {
                    $errors[] = "CT-F01-07 : doublon potentiel - meme beneficiaire + meme nature que ligne {$seenFunctionalKeys[$fkey]}";
                } elseif (in_array($fkey, $existingFunctionalKeys, true)) {
                    $errors[] = "CT-F01-07 : doublon potentiel - une ligne existe deja pour ce beneficiaire et cette nature dans l'exercice {$exerciseYear}";
                }
                $seenFunctionalKeys[$fkey] = $rowNumber;
            }

            if ((int) $normalized['trimestre'] < 1 || (int) $normalized['trimestre'] > 4) {
                $errors[] = "trimestre doit etre 1, 2, 3 ou 4";
            }

            // CT-F01-05 renouvellement + CT-F01-08 renouvellement anticipe
            $isRenewal = !empty($normalized['vehicule_remplace_chassis']);
            $requiresDcgflValidation = false;

            if ($isRenewal) {
                if (!array_key_exists($normalized['vehicule_remplace_chassis'], $existingChassis)) {
                    $errors[] = "CT-F01-05 : vehicule remplace (chassis '{$normalized['vehicule_remplace_chassis']}') introuvable";
                } else {
                    // CT-F01-08 : verification de l'echeance theorique
                    $vehicleId = $existingChassis[$normalized['vehicule_remplace_chassis']];
                    $v = Vehicle::find($vehicleId);
                    if ($v) {
                        $commissioning = $v->commissioning_date ?: $v->delivery_date;
                        if ($commissioning) {
                            try {
                                $theoreticalEnd = (new \DateTime($commissioning))->modify("+{$theoreticalMonths} months");
                                if ($theoreticalEnd > new \DateTime()) {
                                    $requiresDcgflValidation = true;
                                    $warnings[] = "CT-F01-08 : renouvellement anticipe (echeance theorique "
                                        . $theoreticalEnd->format('Y-m-d')
                                        . "). Validation DCGFL requise (RG-F02-06).";
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                    }
                }
            }

            // Si type_besoin colonne absente => deduit du chassis
            // Si fichier precise type_besoin=Renouvellement sans chassis => bloquant sauf derogation documentee
            $needTypeDeclared = strtolower(trim((string) ($normalized['type_besoin'] ?? '')));
            if ($needTypeDeclared === 'renouvellement' && !$isRenewal) {
                $errors[] = "CT-F01-05 : type de besoin 'Renouvellement' mais aucun vehicule remplace fourni.";
            }

            $status = 'valid';
            if (count($errors) > 0) {
                $status = 'blocking';
                $errorCount++;
            } elseif (count($warnings) > 0) {
                $status = 'warning';
                $warningCount++;
                $validCount++;
            } else {
                $validCount++;
            }

            $previewRows[] = [
                'row_number' => $rowNumber,
                'data' => $normalized,
                'errors' => $errors,
                'warnings' => $warnings,
                'requires_dcgfl_validation' => $requiresDcgflValidation,
                'status' => $status,
            ];
        }

        return [
            'headers' => $headers,
            'rows' => $previewRows,
            'row_count' => count($previewRows),
            'valid_count' => $validCount,
            'warning_count' => $warningCount,
            'error_count' => $errorCount,
            'blocking' => $errorCount > 0,
        ];
    }

    /**
     * BPMN F01 CDC p.23 - boucle de correction : re-evalue un preview dont
     * certaines lignes ont ete corrigees en ligne par le Gestionnaire DBCG.
     *
     * On reconstruit un tableau brut equivalent au fichier Excel (normalise)
     * puis on relance la meme pipeline de controles bloquants/warnings que
     * preview(). Avantage : un seul code de controle, pas de divergence.
     *
     * @param array $preview Preview actuel (avec data corrigees dans $preview['rows'][]['data'])
     */
    public function reEvaluate(array $preview, int $exerciseYear): array
    {
        $rawRows = [];
        foreach ($preview['rows'] ?? [] as $row) {
            $data = $row['data'] ?? [];
            // on conserve le numero de ligne Excel d'origine pour la tracabilite
            $data['__row_number'] = $row['row_number'] ?? null;
            $rawRows[] = $data;
        }

        return $this->evaluateRows($rawRows, $exerciseYear, $preview['headers'] ?? array_keys($rawRows[0] ?? []));
    }

    /**
     * Pipeline d'evaluation partage preview() / reEvaluate().
     *
     * @param array $rawRows Tableau normalise [indice => [colonne => valeur]]
     */
    protected function evaluateRows(array $rawRows, int $exerciseYear, array $headers): array
    {
        $categoriesActives = $this->activeCodes('VEH-02');
        $directionsActives = $this->activeCodes('ORG-01');
        $existingChassis = Vehicle::query()
            ->whereNotNull('chassis_number')
            ->pluck('id', 'chassis_number')
            ->toArray();
        $existingEquipmentCodes = ProgramLine::whereNotNull('equipment_code')->pluck('equipment_code')->toArray();

        $theoreticalMonths = 60;
        try {
            $theoreticalMonths = app(PrmResolver::class)->theoreticalUsageMonths();
        } catch (\Throwable $e) {
        }

        $existingFunctionalKeys = ProgramLine::query()
            ->join('vehicle_programs', 'vehicle_programs.id', '=', 'program_lines.program_id')
            ->where('vehicle_programs.exercise_year', $exerciseYear)
            ->selectRaw("CONCAT(COALESCE(beneficiary_matricule,''), '|', nature) as k")
            ->pluck('k')
            ->toArray();

        $seenCodesInFile = [];
        $seenMatriculesContrat = [];
        $seenFunctionalKeys = [];
        $previewRows = [];
        $validCount = 0;
        $warningCount = 0;
        $errorCount = 0;

        foreach ($rawRows as $index => $row) {
            $rowNumber = $row['__row_number'] ?? ($index + 2);
            $errors = [];
            $warnings = [];
            $normalized = $this->normalizeRow(is_array($row) ? $row : []);

            if ((int) $normalized['exercice'] !== $exerciseYear) {
                $errors[] = "exercice ({$normalized['exercice']}) ne correspond pas au programme ({$exerciseYear})";
            }

            foreach (self::REQUIRED_VALUES as $required) {
                if (empty($normalized[$required])) {
                    $errors[] = "CT-F01-01 : champ obligatoire absent '{$required}'";
                }
            }

            if (!in_array($normalized['nature'], ['Vehicule', 'Moto'], true)) {
                $errors[] = "nature invalide : '{$normalized['nature']}' (attendu Vehicule ou Moto)";
            }
            if (!in_array($normalized['type_contrat'], ['Flotte', 'Contrat'], true)) {
                $errors[] = "type_contrat invalide : '{$normalized['type_contrat']}' (attendu Flotte ou Contrat) - CDC p.19";
            }

            if (!empty($normalized['code_equipement'])
                && !preg_match(StoreProgramLineRequest::EQUIPMENT_CODE_REGEX, $normalized['code_equipement'])) {
                $errors[] = "CT-F01-02 : format code_equipement invalide '{$normalized['code_equipement']}' (attendu AASUDAnn, ex 26SUDA01, ou moto 26SUDA01-0001)";
            }

            if ($normalized['categorie'] && !in_array($normalized['categorie'], $categoriesActives, true)) {
                $warnings[] = "categorie '{$normalized['categorie']}' inconnue dans le referentiel VEH-02 actif";
            }
            if ($normalized['direction'] && !in_array($normalized['direction'], $directionsActives, true)) {
                $warnings[] = "direction '{$normalized['direction']}' inconnue dans le referentiel ORG-01 actif";
            }

            if (!empty($normalized['date_livraison_souhaitee'])) {
                try {
                    $dt = new \DateTime($normalized['date_livraison_souhaitee']);
                    $year = (int) $dt->format('Y');
                    $month = (int) $dt->format('n');
                    $quarter = (int) ($normalized['trimestre'] ?? 0);
                    if ($year !== $exerciseYear) {
                        $errors[] = "CT-F01-04 : date_livraison_souhaitee ({$normalized['date_livraison_souhaitee']}) hors de l'exercice {$exerciseYear}";
                    } elseif ($quarter >= 1 && $quarter <= 4) {
                        $expectedMonths = match ($quarter) {
                            1 => [1, 2, 3],
                            2 => [4, 5, 6],
                            3 => [7, 8, 9],
                            4 => [10, 11, 12],
                            default => [],
                        };
                        if (!in_array($month, $expectedMonths, true)) {
                            $errors[] = "CT-F01-04 : la date de livraison souhaitee doit etre comprise dans le trimestre T{$quarter} de l'exercice {$exerciseYear}";
                        }
                    }
                } catch (\Throwable $e) {
                    $errors[] = "date_livraison_souhaitee invalide : '{$normalized['date_livraison_souhaitee']}'";
                }
            }

            $code = $normalized['code_equipement'];
            if ($code) {
                if (isset($seenCodesInFile[$code])) {
                    $errors[] = "CT-F01-02 : doublon code_equipement '{$code}' (deja ligne {$seenCodesInFile[$code]})";
                } else {
                    $seenCodesInFile[$code] = $rowNumber;
                }
                if (in_array($code, $existingEquipmentCodes, true)) {
                    $errors[] = "CT-F01-02 : code_equipement '{$code}' deja utilise dans la base (tous exercices confondus)";
                }
            }

            if ((float) $normalized['budget_unitaire'] <= 0) {
                $errors[] = "budget_unitaire doit etre > 0";
            }

            $matBrut = trim((string) ($normalized['matricule_beneficiaire'] ?? ''));
            $isPool = $matBrut === '' || strcasecmp($matBrut, 'Pool') === 0;
            if (!$isPool) {
                if (isset($seenMatriculesContrat[$matBrut])) {
                    $errors[] = "matricule_beneficiaire '{$matBrut}' deja utilise ligne {$seenMatriculesContrat[$matBrut]} (RG-F01-11)";
                } else {
                    $seenMatriculesContrat[$matBrut] = $rowNumber;
                }
            }

            if (!empty($normalized['matricule_beneficiaire']) && !$isPool) {
                $fkey = $normalized['matricule_beneficiaire'] . '|' . $normalized['nature'];
                if (isset($seenFunctionalKeys[$fkey])) {
                    $errors[] = "CT-F01-07 : doublon potentiel - meme beneficiaire + meme nature que ligne {$seenFunctionalKeys[$fkey]}";
                } elseif (in_array($fkey, $existingFunctionalKeys, true)) {
                    $errors[] = "CT-F01-07 : doublon potentiel - une ligne existe deja pour ce beneficiaire et cette nature dans l'exercice {$exerciseYear}";
                }
                $seenFunctionalKeys[$fkey] = $rowNumber;
            }

            if ((int) $normalized['trimestre'] < 1 || (int) $normalized['trimestre'] > 4) {
                $errors[] = "trimestre doit etre 1, 2, 3 ou 4";
            }

            $isRenewal = !empty($normalized['vehicule_remplace_chassis']);
            $requiresDcgflValidation = false;

            if ($isRenewal) {
                if (!array_key_exists($normalized['vehicule_remplace_chassis'], $existingChassis)) {
                    $errors[] = "CT-F01-05 : vehicule remplace (chassis '{$normalized['vehicule_remplace_chassis']}') introuvable";
                } else {
                    $vehicleId = $existingChassis[$normalized['vehicule_remplace_chassis']];
                    $v = Vehicle::find($vehicleId);
                    if ($v) {
                        $commissioning = $v->commissioning_date ?: $v->delivery_date;
                        if ($commissioning) {
                            try {
                                $theoreticalEnd = (new \DateTime($commissioning))->modify("+{$theoreticalMonths} months");
                                if ($theoreticalEnd > new \DateTime()) {
                                    $requiresDcgflValidation = true;
                                    $warnings[] = "CT-F01-08 : renouvellement anticipe (echeance theorique "
                                        . $theoreticalEnd->format('Y-m-d')
                                        . "). Validation DCGFL requise (RG-F02-06).";
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                    }
                }
            }

            $needTypeDeclared = strtolower(trim((string) ($normalized['type_besoin'] ?? '')));
            if ($needTypeDeclared === 'renouvellement' && !$isRenewal) {
                $errors[] = "CT-F01-05 : type de besoin 'Renouvellement' mais aucun vehicule remplace fourni.";
            }

            $status = 'valid';
            if (count($errors) > 0) {
                $status = 'blocking';
                $errorCount++;
            } elseif (count($warnings) > 0) {
                $status = 'warning';
                $warningCount++;
                $validCount++;
            } else {
                $validCount++;
            }

            $previewRows[] = [
                'row_number' => $rowNumber,
                'data' => $normalized,
                'errors' => $errors,
                'warnings' => $warnings,
                'requires_dcgfl_validation' => $requiresDcgflValidation,
                'status' => $status,
            ];
        }

        return [
            'headers' => $headers,
            'rows' => $previewRows,
            'row_count' => count($previewRows),
            'valid_count' => $validCount,
            'warning_count' => $warningCount,
            'error_count' => $errorCount,
            'blocking' => $errorCount > 0,
        ];
    }

    /**
     * Phase 2 : persiste le Program + ses ProgramLine dans une transaction.
     * Les lignes avec status=blocking sont ignorees.
     */
    public function commit(array $programData, array $preview, ?string $filePath = null): Program
    {
        return DB::transaction(function () use ($programData, $preview, $filePath) {
            $program = Program::create([
                'exercise_year' => $programData['exercise_year'],
                'budget_reference' => $programData['budget_reference'] ?? null,
                'dg_decision_reference' => $programData['dg_decision_reference'] ?? null,
                'dg_decision_date' => $programData['dg_decision_date'] ?? null,
                'budget_validation_date' => $programData['budget_validation_date'] ?? null,
                'notified_amount' => $programData['notified_amount'] ?? null,
                'consolidated_amount' => $this->computeConsolidatedAmount($preview),
                'status' => 'draft',
                'imported_by' => Auth::id(),
                'imported_at' => now(),
                'import_file_path' => $filePath,
                'anomaly_report' => $this->buildAnomalyReport($preview),
            ]);

            foreach ($preview['rows'] as $row) {
                if ($row['status'] === 'blocking') {
                    continue;
                }

                $data = $row['data'];
                $isRenewal = !empty($data['vehicule_remplace_chassis']);
                $replacedVehicleId = null;
                if ($isRenewal) {
                    $replacedVehicleId = Vehicle::where('chassis_number', $data['vehicule_remplace_chassis'])
                        ->value('id');
                }

                $provisional = empty($data['code_equipement']);
                $equipmentCode = $data['code_equipement'];
                if ($provisional && !empty($data['structure'])) {
                    try {
                        $equipmentCode = $this->codeGenerator->generate(substr($data['structure'], 0, 4), true);
                    } catch (\Throwable $e) {
                        $equipmentCode = 'PROV-' . uniqid();
                    }
                }

                $tags = [];
                if ($isRenewal) {
                    $tags[] = 'renouvellement_programme';
                }

                ProgramLine::create([
                    'program_id' => $program->id,
                    'origin' => 'budget',
                    'nature' => $data['nature'],
                    'category_code' => $data['categorie'] ?? null,
                    'need_type' => $isRenewal ? 'renouvellement' : 'extension',
                    'contract_type' => $data['type_contrat'],
                    'equipment_code' => $equipmentCode,
                    'equipment_code_provisional' => $provisional,
                    'beneficiary_matricule' => (!empty($data['matricule_beneficiaire']) && strcasecmp($data['matricule_beneficiaire'], 'Pool') !== 0)
                        ? $data['matricule_beneficiaire']
                        : null,
                    // Pool implicite si matricule vide ou si le libelle "Pool" a ete saisi (CDC p.19)
                    'beneficiary_pool' => empty($data['matricule_beneficiaire'])
                        || strcasecmp((string) $data['matricule_beneficiaire'], 'Pool') === 0,
                    'structure_code' => $data['structure'] ?? null,
                    'ci' => $data['ci'] ?? null,
                    'desired_delivery_date' => $data['date_livraison_souhaitee'] ?? null,
                    'quarter' => (int) ($data['trimestre'] ?? 1),
                    'quantity' => (int) ($data['quantite'] ?? 1),
                    'unit_budget' => (float) ($data['budget_unitaire'] ?? 0),
                    'budgeted_model_code' => $data['modele_budget_code'] ?? null,
                    'replaced_vehicle_id' => $replacedVehicleId,
                    'prevision_financing' => $data['prevision_financement'] ?? null,
                    'status' => 'draft',
                    'tags' => $tags,
                    'observations' => $data['observations'] ?? null,
                    'anomaly_flags' => $row['warnings'] ?: null,
                    'requires_dcgfl_validation' => (bool) ($row['requires_dcgfl_validation'] ?? false),
                    'import_row_number' => $row['row_number'],
                    'created_by' => Auth::id(),
                ]);
            }

            return $program->fresh('lines');
        });
    }

    protected function buildAnomalyReport(array $preview): array
    {
        return [
            'row_count' => $preview['row_count'],
            'valid_count' => $preview['valid_count'],
            'warning_count' => $preview['warning_count'],
            'error_count' => $preview['error_count'],
            'skipped' => array_values(array_filter($preview['rows'], fn ($r) => $r['status'] === 'blocking')),
        ];
    }

    protected function computeConsolidatedAmount(array $preview): float
    {
        $total = 0.0;
        foreach ($preview['rows'] as $row) {
            if ($row['status'] === 'blocking') {
                continue;
            }
            $q = (int) ($row['data']['quantite'] ?? 1);
            $u = (float) ($row['data']['budget_unitaire'] ?? 0);
            $total += $q * $u;
        }
        return round($total, 2);
    }

    /**
     * Normalise une ligne : trim, casts legers, format de date.
     */
    protected function normalizeRow(array $row): array
    {
        $out = [];
        foreach (self::EXPECTED_COLUMNS as $col) {
            $value = $row[$col] ?? null;
            if (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    $value = null;
                }
            }
            $out[$col] = $value;
        }

        if (!empty($out['date_livraison_souhaitee'])) {
            try {
                if (is_numeric($out['date_livraison_souhaitee'])) {
                    // Excel date serial
                    $out['date_livraison_souhaitee'] = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject(
                        (float) $out['date_livraison_souhaitee']
                    )->format('Y-m-d');
                } else {
                    $out['date_livraison_souhaitee'] = Carbon::parse($out['date_livraison_souhaitee'])->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // On laisse la valeur brute : le controleur la signalera comme invalide.
            }
        }

        if (!empty($out['nature'])) {
            $n = strtolower($out['nature']);
            $out['nature'] = str_starts_with($n, 'moto') ? 'Moto' : 'Vehicule';
        }
        if (!empty($out['type_contrat'])) {
            $t = ucfirst(strtolower($out['type_contrat']));
            // CDC p.19 : Flotte / Contrat uniquement. VSC (ancienne codification) -> Contrat.
            if (in_array($t, ['Vsc', 'Sc'], true)) {
                $t = 'Contrat';
            }
            $out['type_contrat'] = $t;
        }

        return $out;
    }

    protected function activeCodes(string $referentialCode): array
    {
        $referential = Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            return [];
        }
        return ReferentialValue::where('referential_id', $referential->id)
            ->where('status', 'active')
            ->pluck('code')
            ->toArray();
    }
}
