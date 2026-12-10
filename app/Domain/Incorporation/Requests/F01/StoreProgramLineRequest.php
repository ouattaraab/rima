<?php

namespace App\Domain\Incorporation\Requests\F01;

use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F01 - Creation d'une ligne de programme.
 * Regles PRIMA Phase 2 v1.0 (p.19-23) :
 *   - RG-F01-03 quantite = 1
 *   - RG-F01-04 unicite code equipement (parc entier)
 *   - RG-F01-05 enveloppe calculee
 *   - RG-F01-11 beneficiaire exclusif (Matricule XOR Pool)
 *   - RG-F01-12 code equipement provisoire autorise
 *   - CT-F01-02 format metier code equipement : AASUDAnn (AA=annee, SUD=direction,
 *     A=type immo, nn=n ordre), ex 26SUDA01 ; sous-numero moto 26SUDA01-0001
 *   - CT-F01-02 format metier code immo DBCG : TTTnnnn (TTT in 101/102/111/112)
 *   - CT-F01-04 date de livraison souhaitee doit etre coherente avec le trimestre
 *     declare, dans l'exercice du programme
 */
class StoreProgramLineRequest extends FormRequest
{
    /** Code equipement : AASUDAnn, optionnel -0001 pour sous-numero moto (CT-F01-02). */
    public const EQUIPMENT_CODE_REGEX = '/^\d{2}[A-Z]{3}[A-Z]\d{2}(-\d{4})?$/';

    /** Code immo DBCG : prefixe 101/102/111/112 + 4 a 6 chiffres n ordre (CT-F01-02). */
    public const DBCG_IMMO_CODE_REGEX = '/^(101|102|111|112)\d{4,6}$/';

    public function authorize(): bool
    {
        return $this->user()?->can('program.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'nature' => ['required', Rule::in(['Vehicule', 'Moto'])],
            'contract_type' => ['required', Rule::in(['Flotte', 'Contrat'])],
            'category_code' => ['required', 'string', 'max:50'],
            'need_type' => ['required', Rule::in(['renouvellement', 'extension'])],

            'equipment_code' => [
                'nullable',
                'string',
                'max:50',
                'regex:' . self::EQUIPMENT_CODE_REGEX,
                Rule::unique('program_lines', 'equipment_code')->whereNull('deleted_at'),
            ],
            'dbcg_immo_code' => [
                'nullable',
                'string',
                'max:20',
                'regex:' . self::DBCG_IMMO_CODE_REGEX,
            ],

            'structure_code' => ['required', 'string', 'max:20'],
            'ci' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9_-]+$/'],

            'beneficiary_matricule' => ['nullable', 'string', 'max:10'],
            'beneficiary_pool' => ['sometimes', 'boolean'],

            'desired_delivery_date' => ['required', 'date'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],

            'quantity' => ['required', 'integer', 'min:1', 'max:1'],
            'unit_budget' => ['required', 'numeric', 'min:1'],

            'budgeted_model_code' => ['nullable', 'string', 'max:50'],

            'replaced_vehicle_chassis' => ['nullable', 'string', 'max:50'],
            'prevision_financing' => ['nullable', Rule::in(['credit_bail', 'funds_own'])],
            'observations' => ['nullable', 'string', 'max:2000'],

            'anomaly_documented' => ['sometimes', 'boolean'],
            'anomaly_documentation_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'equipment_code.regex' => "Format code equipement invalide (attendu : AASUDAnn, ex '26SUDA01' ou moto '26SUDA01-0001') - CT-F01-02.",
            'dbcg_immo_code.regex' => "Format code immo DBCG invalide (attendu : prefixe 101/102/111/112 + n d'ordre, ex '1025645') - CT-F01-02.",
            'ci.regex' => "Centre d'imputation : caracteres alphanumeriques uniquement, max 10.",
            'contract_type.in' => "Type de contrat invalide (attendu : Flotte ou Contrat) - CDC p.19.",
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation (CDC p.19).
     */
    public function attributes(): array
    {
        return [
            'nature'                     => 'Nature',
            'contract_type'              => 'Type de contrat',
            'category_code'              => 'Categorie',
            'need_type'                  => 'Type de besoin',
            'equipment_code'             => 'Code equipement',
            'dbcg_immo_code'             => 'Code immo DBCG',
            'structure_code'             => 'Structure',
            'ci'                         => "Centre d'imputation",
            'beneficiary_matricule'      => 'Matricule beneficiaire',
            'beneficiary_pool'           => 'Pool',
            'desired_delivery_date'      => 'Date de livraison souhaitee',
            'quarter'                    => 'Trimestre',
            'quantity'                   => 'Quantite',
            'unit_budget'                => 'Budget unitaire',
            'budgeted_model_code'        => 'Modele budgete',
            'replaced_vehicle_chassis'   => 'Chassis du vehicule remplace',
            'prevision_financing'        => 'Mode de financement previsionnel',
            'observations'               => 'Observations',
            'anomaly_documented'         => 'Derogation documentee',
            'anomaly_documentation_note' => 'Note de derogation',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $data = $v->getData();

            // RG-F01-11 : beneficiaire exclusif (Matricule XOR Pool)
            $pool = (bool) ($data['beneficiary_pool'] ?? false);
            $matricule = trim((string) ($data['beneficiary_matricule'] ?? ''));

            if ($pool && $matricule !== '') {
                $v->errors()->add(
                    'beneficiary_pool',
                    'Un beneficiaire est soit un matricule RH, soit "Pool", jamais les deux (RG-F01-11).'
                );
            }
            if (!$pool && $matricule === '') {
                $v->errors()->add(
                    'beneficiary_matricule',
                    'Beneficiaire obligatoire : renseignez un matricule RH ou cochez "Pool" (CDC p.19).'
                );
            }

            // CT-F01-05 : renouvellement -> vehicule remplace obligatoire, sauf derogation
            if (($data['need_type'] ?? null) === 'renouvellement') {
                $hasReplaced = !empty($data['replaced_vehicle_chassis']);
                $documented = (bool) ($data['anomaly_documented'] ?? false);
                if (!$hasReplaced && !$documented) {
                    $v->errors()->add(
                        'replaced_vehicle_chassis',
                        'Vehicule remplace obligatoire pour un renouvellement (CT-F01-05). Cochez "derogation documentee" si exception.'
                    );
                }
                if (!$hasReplaced && $documented && empty($data['anomaly_documentation_note'])) {
                    $v->errors()->add(
                        'anomaly_documentation_note',
                        'La derogation doit etre documentee (RG-F02-07).'
                    );
                }
                if ($hasReplaced) {
                    $exists = Vehicle::where('chassis_number', $data['replaced_vehicle_chassis'])->exists();
                    if (!$exists) {
                        $v->errors()->add(
                            'replaced_vehicle_chassis',
                            "Aucun vehicule du parc avec ce chassis : '{$data['replaced_vehicle_chassis']}'."
                        );
                    }
                }
            }

            // CT-F01-04 enrichi : date livraison dans le trimestre declare ET dans l'exercice
            $program = $this->route('program');
            if ($program && !empty($data['desired_delivery_date']) && !empty($data['quarter'])) {
                try {
                    $dt = new \DateTime($data['desired_delivery_date']);
                    $year = (int) $dt->format('Y');
                    $month = (int) $dt->format('n');
                    $quarter = (int) $data['quarter'];
                    $exerciseYear = (int) $program->exercise_year;

                    if ($year !== $exerciseYear) {
                        $v->errors()->add(
                            'desired_delivery_date',
                            "La date de livraison doit etre dans l'exercice {$exerciseYear} (CT-F01-04)."
                        );
                    } else {
                        $expectedMonths = match ($quarter) {
                            1 => [1, 2, 3],
                            2 => [4, 5, 6],
                            3 => [7, 8, 9],
                            4 => [10, 11, 12],
                            default => [],
                        };
                        if (!in_array($month, $expectedMonths, true)) {
                            $v->errors()->add(
                                'desired_delivery_date',
                                "La date de livraison souhaitee doit etre comprise dans le trimestre T{$quarter} de l'exercice {$exerciseYear} (CT-F01-04)."
                            );
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
        });
    }
}
