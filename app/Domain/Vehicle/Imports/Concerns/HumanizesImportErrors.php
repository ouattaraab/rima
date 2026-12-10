<?php

namespace App\Domain\Vehicle\Imports\Concerns;

/**
 * Trait pour convertir les exceptions techniques d'import en messages utilisateur.
 * Le message brut reste loggue dans laravel.log pour le debug.
 */
trait HumanizesImportErrors
{
    private function humanizeError(\Throwable $e): string
    {
        $msg = $e->getMessage();

        if (preg_match("/Data truncated for column '([^']+)'/", $msg, $m)) {
            return "Champ '" . $this->columnLabel($m[1]) . "' : valeur non reconnue (verifiez l'orthographe)";
        }
        if (preg_match("/Data too long for column '([^']+)'/", $msg, $m)) {
            return "Champ '" . $this->columnLabel($m[1]) . "' : valeur trop longue";
        }
        if (preg_match("/Field '([^']+)' doesn't have a default value/", $msg, $m)) {
            return "Champ obligatoire manquant : " . $this->columnLabel($m[1]);
        }
        if (preg_match("/Column '([^']+)' cannot be null/", $msg, $m)) {
            return "Champ obligatoire vide : " . $this->columnLabel($m[1]);
        }
        if (preg_match("/Duplicate entry '([^']+)' for key '([^']+)'/", $msg, $m)) {
            return "Doublon : '{$m[1]}' deja existant en base";
        }
        if (str_contains($msg, 'foreign key constraint')) {
            return "Reference invalide (probablement structure, marque ou categorie inconnue)";
        }
        if (str_contains($msg, 'Could not parse') || str_contains($msg, 'Invalid date')) {
            return "Format de date invalide (attendu : JJ/MM/AAAA)";
        }
        if (preg_match("/Out of range value for column '([^']+)'/", $msg, $m)) {
            return "Champ '" . $this->columnLabel($m[1]) . "' : valeur hors limites";
        }
        if (strlen($msg) < 200 && !str_contains($msg, 'SQLSTATE')) {
            return $msg;
        }
        if (preg_match('/SQLSTATE\[[A-Z0-9]+\]:?\s*([^:]+):\s*\d*\s*([^\(]+)/', $msg, $m)) {
            return "Erreur BDD : " . trim($m[2]);
        }
        return substr($msg, 0, 120) . '...';
    }

    private function columnLabel(string $col): string
    {
        $map = [
            'vehicle_type' => 'type_vehicule (doit etre Auto)',
            'category' => 'categorie',
            'brand' => 'marque',
            'model' => 'modele',
            'registration_number' => 'immatriculation',
            'chassis_number' => 'n_chassis',
            'fuel_type' => 'carburant',
            'color' => 'couleur',
            'seats_count' => 'places',
            'load_capacity' => 'charge_utile',
            'mileage' => 'kilometrage',
            'status' => 'statut',
            'structure_ci' => 'structure',
            'commissioning_date' => 'date_mise_en_circulation',
            'contract_type' => 'type_contrat',
            'technical_inspection_date' => 'date_controle_technique',
            'is_insured' => 'assure',
            'insurance_company' => 'compagnie_assurance',
            'policy_number' => 'numero_police',
            'insurance_start_date' => 'debut_assurance',
            'insurance_end_date' => 'fin_assurance',
            'user_matricule' => 'matricule_conducteur',
            'user_driver_license' => 'permis_conducteur',
            'has_roll_bars' => 'arceaux',
            'engine_displacement' => 'cylindree',
            'transmission' => 'transmission',
            'special_equipment' => 'equipements_speciaux',
            'temporary_registration' => 'immatriculation_provisoire',
            'code_immo_dfc' => 'code_immo_dfc',
            'code_immo_dbcg' => 'code_immo_dbcg',
            'code_equipement' => 'code_equipement',
            'financing_mode' => 'mode_financement',
            'bank_name' => 'banque',
            'contract_number' => 'numero_contrat',
            'withdrawal_amount' => 'montant_prelevement',
            'withdrawal_duration_months' => 'duree_prelevement_mois',
            'withdrawal_start_date' => 'date_debut_prelevement',
            'withdrawal_end_date' => 'date_fin_prelevement',
            'contract_start_date' => 'date_debut_contrat',
            'provision_date' => 'date_mise_disposition',
        ];
        return $map[$col] ?? $col;
    }
}
