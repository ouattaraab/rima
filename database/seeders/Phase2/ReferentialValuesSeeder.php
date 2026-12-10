<?php

namespace Database\Seeders\Phase2;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * F42 - Valeurs initiales des referentiels Phase 2.
 *
 * Charge les valeurs connues du CDC avec effective_from = 2026-01-01 et
 * status = 'active' pour les valeurs figees ; 'draft' pour celles avec
 * valeur hypothetique issue de HYPOTHESES_TRAVAIL_MVP1.md §H5.
 *
 * Idempotent : chaque valeur est unique sur (referential_id, code, effective_from).
 */
class ReferentialValuesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $effectiveFrom = '2026-01-01';

            $count = 0;
            $count += $this->seedVehValues($effectiveFrom);
            $count += $this->seedStaValues($effectiveFrom);
            $count += $this->seedBudValues($effectiveFrom);
            $count += $this->seedMotValues($effectiveFrom);
            $count += $this->seedPrmValues($effectiveFrom);

            $this->command?->info("Valeurs referentielles initiales : {$count} valeurs creees.");
        });
    }

    /**
     * Ajoute une valeur idempotente.
     */
    private function addValue(string $referentialCode, string $code, string $label, array $valueJson = [], string $status = 'active', string $effectiveFrom = '2026-01-01'): bool
    {
        $referential = Referential::where('code', $referentialCode)->first();
        if (!$referential) {
            return false;
        }

        $exists = ReferentialValue::where('referential_id', $referential->id)
            ->where('code', $code)
            ->where('effective_from', $effectiveFrom)
            ->exists();

        if ($exists) {
            return false;
        }

        ReferentialValue::create([
            'referential_id' => $referential->id,
            'code' => $code,
            'label' => $label,
            'value_json' => $valueJson,
            'status' => $status,
            'effective_from' => $effectiveFrom,
            'motif' => 'Chargement initial - Phase 2 MVP 1',
        ]);
        return true;
    }

    // ---------- VEH ----------

    private function seedVehValues(string $date): int
    {
        $c = 0;

        // VEH-01 Nature
        $c += (int) $this->addValue('VEH-01', 'VEHICULE', 'Vehicule', ['sort' => 1], 'active', $date);
        $c += (int) $this->addValue('VEH-01', 'MOTO', 'Moto', ['sort' => 2], 'active', $date);

        // VEH-02 Categorie
        foreach ([
            ['BERLINE', 'Berline', 'Vehicule'],
            ['SUV', 'SUV', 'Vehicule'],
            ['PICKUP', 'Pick-up', 'Vehicule'],
            ['UTILITAIRE', 'Utilitaire', 'Vehicule'],
            ['TOURISME', 'Tourisme', 'Vehicule'],
            ['MOTO_URBAINE', 'Moto urbaine', 'Moto'],
            ['MOTO_TOUT_TERRAIN', 'Moto tout-terrain', 'Moto'],
        ] as [$code, $label, $nature]) {
            $c += (int) $this->addValue('VEH-02', $code, $label, ['nature' => $nature], 'active', $date);
        }

        // VEH-03 Type de contrat
        $c += (int) $this->addValue('VEH-03', 'FLOTTE', 'Flotte', ['code_dbcg_prefix' => '102'], 'active', $date);
        $c += (int) $this->addValue('VEH-03', 'CONTRAT', 'Contrat (VSC)', ['code_dbcg_prefix' => '111'], 'active', $date);
        $c += (int) $this->addValue('VEH-03', 'FLOTTE_DG', 'Flotte DG', ['code_dbcg_prefix' => '101'], 'active', $date);

        // VEH-04 Type affectation
        $c += (int) $this->addValue('VEH-04', 'NOMINATIVE', 'Nominative', [], 'active', $date);
        $c += (int) $this->addValue('VEH-04', 'POOL', 'Pool', [], 'active', $date);

        // VEH-06 Energie
        foreach ([
            ['ESSENCE', 'Essence'],
            ['DIESEL', 'Diesel'],
            ['HYBRIDE', 'Hybride'],
            ['ELECTRIQUE', 'Electrique'],
            ['GPL', 'GPL'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('VEH-06', $code, $label, [], 'active', $date);
        }

        // VEH-07 Transmission
        $c += (int) $this->addValue('VEH-07', 'MANUELLE', 'Manuelle', [], 'active', $date);
        $c += (int) $this->addValue('VEH-07', 'AUTOMATIQUE', 'Automatique', [], 'active', $date);
        $c += (int) $this->addValue('VEH-07', 'SEMI_AUTO', 'Semi-automatique', [], 'active', $date);

        // VEH-08 Dotation de bord
        foreach ([
            ['CLE_PRINCIPALE', 'Cle principale'],
            ['CLE_SECOURS', 'Cle de secours'],
            ['ROUE_SECOURS', 'Roue de secours'],
            ['CRIC', 'Cric'],
            ['TRIANGLE', 'Triangle'],
            ['EXTINCTEUR', 'Extincteur'],
            ['TROUSSE_SECOURS', 'Trousse de secours'],
            ['ARCEAUX', 'Arceaux'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('VEH-08', $code, $label, [], 'active', $date);
        }

        // VEH-09 Pieces administratives
        foreach ([
            ['CARTE_GRISE', 'Carte grise'],
            ['IMMAT_PROVISOIRE', 'Immatriculation provisoire'],
            ['ATTESTATION_ASSURANCE', "Attestation d'assurance"],
            ['VISITE_TECHNIQUE', 'Visite technique'],
            ['VIGNETTE', 'Vignette'],
            ['CERTIFICAT_CONFORMITE', 'Certificat de conformite'],
            ['BON_LIVRAISON', 'Bon de livraison'],
            ['CARNET_GARANTIE', "Carnet de garantie et d'entretien"],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('VEH-09', $code, $label, [], 'active', $date);
        }

        // VEH-10 Format immatriculation
        $c += (int) $this->addValue('VEH-10', 'PROVISOIRE', 'Provisoire', ['pattern' => 'TMP-XXXXXX'], 'active', $date);
        $c += (int) $this->addValue('VEH-10', 'DEFINITIVE', 'Definitive', ['pattern' => '9999 XX 00'], 'active', $date);

        return $c;
    }

    // ---------- STA ----------

    private function seedStaValues(string $date): int
    {
        $c = 0;

        // STA-01 Statuts vehicule
        foreach ([
            ['PLANIFIE', 'Planifie', 1],
            ['EN_PREPARATION', 'En preparation', 2],
            ['COMMANDE', 'Commande', 3],
            ['DISPONIBLE', 'Disponible', 4],
            ['EN_SERVICE', 'En service', 5],
            ['EN_SORTIE', 'En sortie', 6],
            ['SORTI', 'Sorti', 7],
            ['ANNULE', 'Annule', 99],
        ] as [$code, $label, $sort]) {
            $c += (int) $this->addValue('STA-01', $code, $label, ['sort' => $sort], 'active', $date);
        }

        // STA-02 Tags vehicule
        foreach ([
            ['RENOUVELLEMENT_PROGRAMME', 'Renouvellement programme'],
            ['EN_LOCATION_INTERNE', 'En location interne'],
            ['DEMANDE_MAINTENANCE', 'Demande maintenance'],
            ['EN_MAINTENANCE', 'En maintenance'],
            ['SINISTRE', 'Sinistre'],
            ['EN_REPARATION', 'En reparation'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('STA-02', $code, $label, [], 'active', $date);
        }

        // STA-03 Statut financement
        $c += (int) $this->addValue('STA-03', 'GAGE', 'Gage', [], 'active', $date);
        $c += (int) $this->addValue('STA-03', 'FONDS_PROPRE', 'Fonds propre', [], 'active', $date);

        // STA-04 Etats du gage
        foreach ([
            ['GAGE', 'Gage'],
            ['SOLDE', 'Solde'],
            ['MAINLEVEE_DEMANDEE', 'Mainlevee demandee'],
            ['MAINLEVEE_OBTENUE', 'Mainlevee obtenue'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('STA-04', $code, $label, [], 'active', $date);
        }

        // STA-05 Etats demande hors budget
        foreach ([
            ['BROUILLON', 'Brouillon'],
            ['SOUMISE', 'Soumise'],
            ['VALIDEE', 'Validee'],
            ['COMPLEMENT_DEMANDE', 'Complement demande'],
            ['REPORTEE', 'Reportee'],
            ['REJETEE', 'Rejetee'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('STA-05', $code, $label, [], 'active', $date);
        }

        // STA-12 Etats grille et modeles
        foreach ([
            ['GRID_REVISION', 'Grille en revision'],
            ['GRID_VALIDEE', 'Grille validee'],
            ['GRID_ARCHIVEE', 'Grille archivee'],
            ['MODEL_BROUILLON', 'Modele brouillon'],
            ['MODEL_ACTIF', 'Modele actif'],
            ['MODEL_INACTIF', 'Modele inactif'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('STA-12', $code, $label, [], 'active', $date);
        }

        // STA-13 Etats valeur de reference
        foreach ([
            ['BROUILLON', 'Brouillon'],
            ['PROGRAMMEE', 'Programmee'],
            ['EN_VIGUEUR', 'En vigueur'],
            ['ECHUE', 'Echue / Inactive'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('STA-13', $code, $label, [], 'active', $date);
        }

        return $c;
    }

    // ---------- BUD ----------

    private function seedBudValues(string $date): int
    {
        $c = 0;

        // BUD-01 Exercice budgetaire
        $c += (int) $this->addValue('BUD-01', '2026', 'Exercice 2026', ['year' => 2026], 'active', $date);
        $c += (int) $this->addValue('BUD-01', '2027', 'Exercice 2027', ['year' => 2027], 'draft', $date);

        // BUD-02 Type de besoin
        $c += (int) $this->addValue('BUD-02', 'RENOUVELLEMENT', 'Renouvellement', [], 'active', $date);
        $c += (int) $this->addValue('BUD-02', 'EXTENSION', 'Extension', [], 'active', $date);

        // BUD-03 Origine du besoin
        $c += (int) $this->addValue('BUD-03', 'BUDGET', 'Budget', [], 'active', $date);
        $c += (int) $this->addValue('BUD-03', 'HORS_BUDGET', 'Hors budget', [], 'active', $date);

        // BUD-04 Nature besoin hors budget
        $c += (int) $this->addValue('BUD-04', 'RENOUVELLEMENT_ANTICIPE', 'Renouvellement anticipe', [], 'active', $date);
        $c += (int) $this->addValue('BUD-04', 'EXTENSION_NON_BUDGETISEE', 'Extension non budgetisee', [], 'active', $date);

        // BUD-05 Motifs hors budget
        foreach ([
            ['SINISTRE', 'Sinistre'],
            ['DEFAILLANCE_TECHNIQUE', 'Defaillance technique'],
            ['SITUATION_PARTICULIERE', 'Situation particuliere'],
            ['NOMINATION', 'Nomination'],
            ['PROJET', 'Projet'],
            ['BESOIN_OPERATIONNEL_NOUVEAU', 'Besoin operationnel nouveau'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('BUD-05', $code, $label, [], 'active', $date);
        }

        // BUD-09 Prefixes code immo DBCG
        $c += (int) $this->addValue('BUD-09', '111', 'Contrat 4 ans', ['duree_annees' => 4], 'active', $date);
        $c += (int) $this->addValue('BUD-09', '112', 'Contrat 5 ans', ['duree_annees' => 5], 'active', $date);
        $c += (int) $this->addValue('BUD-09', '102', 'Vehicule flotte', [], 'active', $date);
        $c += (int) $this->addValue('BUD-09', '101', 'Vehicule flotte DG', [], 'active', $date);

        return $c;
    }

    // ---------- MOT ----------

    private function seedMotValues(string $date): int
    {
        $c = 0;

        // MOT-01 Mode financement
        $c += (int) $this->addValue('MOT-01', 'FONDS_PROPRE', 'Fonds propres', [], 'active', $date);
        $c += (int) $this->addValue('MOT-01', 'CREDIT_BAIL', 'Credit-bail', [], 'active', $date);

        // MOT-03 Motifs changement/substitution modele
        foreach ([
            ['ARRET_PRODUCTION', 'Arret de production'],
            ['DISPONIBILITE_INSUFFISANTE', 'Disponibilite insuffisante'],
            ['EVOLUTION_BESOIN', 'Evolution / inadaptation du besoin'],
            ['AUTRE', 'Autre'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('MOT-03', $code, $label, [], 'active', $date);
        }

        // MOT-04 Motifs changement immatriculation
        foreach ([
            ['PROVISOIRE_VERS_DEFINITIVE', 'Provisoire vers definitive'],
            ['RE_IMMATRICULATION', 'Re-immatriculation'],
            ['PERTE_PLAQUES', 'Perte des plaques'],
        ] as [$code, $label]) {
            $c += (int) $this->addValue('MOT-04', $code, $label, [], 'active', $date);
        }

        // MOT-06 Types de location
        $c += (int) $this->addValue('MOT-06', 'INTERNE', 'Interne', [], 'active', $date);
        $c += (int) $this->addValue('MOT-06', 'EXTERNE', 'Externe', [], 'active', $date);

        // MOT-07 Types maintenance
        $c += (int) $this->addValue('MOT-07', 'PANNE', 'Panne', [], 'active', $date);
        $c += (int) $this->addValue('MOT-07', 'ACCIDENT', 'Accident', [], 'active', $date);
        $c += (int) $this->addValue('MOT-07', 'PREVENTIF', 'Preventif', [], 'active', $date);

        // MOT-10 Decisions orientation
        $c += (int) $this->addValue('MOT-10', 'MAINTIEN', 'Maintien (affectation ou pool)', [], 'active', $date);
        $c += (int) $this->addValue('MOT-10', 'REFORME', 'Reforme', [], 'active', $date);

        // MOT-11 Modes de cession
        $c += (int) $this->addValue('MOT-11', 'COMMISSION_VENTE', 'Commission de vente', [], 'active', $date);
        $c += (int) $this->addValue('MOT-11', 'DECISION_DG', 'Decision DG', [], 'active', $date);
        $c += (int) $this->addValue('MOT-11', 'CESSION_VSC', 'Cession contractuelle (VSC)', [], 'active', $date);

        return $c;
    }

    // ---------- PRM ----------

    /**
     * Les 44 parametres : 8 valeurs CDC fixes + 36 valeurs par defaut (hypothese H5).
     * Status 'active' pour les 8 fixes + les hypotheses critiques retenues en H5.
     * Status 'draft' pour les autres (le client devra les fixer).
     */
    private function seedPrmValues(string $date): int
    {
        $c = 0;

        $params = [
            // PRM-01 : fixe CDC
            ['PRM-01', 'DEFAULT', 'J-90', ['value' => 90, 'unit' => 'jours'], 'active'],
            // PRM-02 : partiellement fixe dans CDC (contrat 4/5 ans), defaut flotte en hypothese
            ['PRM-02', 'DEFAULT', '60 mois', ['value' => 60, 'unit' => 'mois'], 'active'],
            // PRM-03 : hypothese H5 = 6 mois
            ['PRM-03', 'DEFAULT', '6 mois', ['value' => 6, 'unit' => 'mois'], 'active'],
            // PRM-04 : hypothese 15 jours
            ['PRM-04', 'DEFAULT', '15 jours', ['value' => 15, 'unit' => 'jours'], 'draft'],
            // PRM-05 : hypothese H5 = 10 %
            ['PRM-05', 'DEFAULT', '10 %', ['value' => 10, 'unit' => 'pourcent'], 'active'],
            // PRM-06 : hypothese H5 = 3
            ['PRM-06', 'DEFAULT', '3 offres', ['value' => 3, 'unit' => 'nombre'], 'active'],
            // PRM-07 : hypothese 14 jours
            ['PRM-07', 'DEFAULT', '14 jours', ['value' => 14, 'unit' => 'jours'], 'draft'],
            // PRM-08 : hypothese mensuelle
            ['PRM-08', 'DEFAULT', 'Mensuelle', ['value' => 'mensuelle'], 'draft'],
            // PRM-09 : hypothese H5 = 14 jours
            ['PRM-09', 'DEFAULT', 'J-14', ['value' => 14, 'unit' => 'jours'], 'active'],
            // PRM-10 : hypothese 30 jours
            ['PRM-10', 'DEFAULT', '30 jours', ['value' => 30, 'unit' => 'jours'], 'draft'],
            // PRM-11 : hypothese H5
            ['PRM-11', 'DEFAULT', 'JPG/PNG 5 Mo 1280px', ['max_mb' => 5, 'min_width_px' => 1280, 'formats' => ['jpg', 'jpeg', 'png']], 'active'],
            // PRM-12 a PRM-18 : drafts
            ['PRM-12', 'DEFAULT', '5 jours', ['value' => 5, 'unit' => 'jours'], 'draft'],
            ['PRM-13', 'DEFAULT', '30 jours', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-14', 'DEFAULT', '15 jours', ['value' => 15, 'unit' => 'jours'], 'draft'],
            ['PRM-15', 'DEFAULT', 'J-30', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-16', 'DEFAULT', '30 jours', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-17', 'DEFAULT', 'J-30 (contrat 3 ans)', ['value' => 30, 'unit' => 'jours', 'duree_contrat_mois' => 36], 'active'],
            ['PRM-18', 'DEFAULT', '10 M FCFA', ['value' => 10000000, 'unit' => 'FCFA'], 'active'],
            // PRM-19 : fixe CDC 48h
            ['PRM-19', 'DEFAULT', '48 heures', ['value' => 48, 'unit' => 'heures'], 'active'],
            // PRM-20 : fixe CDC 7 jours ouvrables
            ['PRM-20', 'DEFAULT', '7 jours ouvrables', ['value' => 7, 'unit' => 'jours_ouvrables'], 'active'],
            // PRM-21 a PRM-25 : drafts
            ['PRM-21', 'DEFAULT', 'J-3', ['value' => 3, 'unit' => 'jours'], 'draft'],
            ['PRM-22', 'DEFAULT', '30 jours', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-23', 'DEFAULT', 'par modele', [], 'draft'],
            ['PRM-24', 'DEFAULT', '3 prises / mois', ['value' => 3, 'unit' => 'nombre_par_mois'], 'draft'],
            ['PRM-25', 'DEFAULT', '7 jours', ['value' => 7, 'unit' => 'jours'], 'draft'],
            // PRM-26 : fixe CDC 1 M FCFA
            ['PRM-26', 'DEFAULT', '1 000 000 FCFA', ['value' => 1000000, 'unit' => 'FCFA'], 'active'],
            ['PRM-27', 'DEFAULT', 'par modele', [], 'draft'],
            ['PRM-28', 'DEFAULT', '12 mois', ['value' => 12, 'unit' => 'mois'], 'draft'],
            ['PRM-29', 'DEFAULT', '15 jours', ['value' => 15, 'unit' => 'jours'], 'draft'],
            ['PRM-30', 'DEFAULT', '3 pannes / 3 mois', ['value' => 3, 'unit' => 'nombre_par_trimestre'], 'draft'],
            // PRM-31 : fixe CDC debut aout
            ['PRM-31', 'DEFAULT', 'Debut aout', ['month' => 8, 'day' => 1], 'active'],
            // PRM-32 : fixe CDC 48h
            ['PRM-32', 'DEFAULT', '48 heures', ['value' => 48, 'unit' => 'heures'], 'active'],
            ['PRM-33', 'DEFAULT', '60 jours', ['value' => 60, 'unit' => 'jours'], 'draft'],
            ['PRM-34', 'DEFAULT', '2 sinistres / 12 mois', ['value' => 2, 'unit' => 'nombre_par_an'], 'draft'],
            ['PRM-35', 'DEFAULT', '15 jours', ['value' => 15, 'unit' => 'jours'], 'draft'],
            ['PRM-36', 'DEFAULT', '15 jours', ['value' => 15, 'unit' => 'jours'], 'draft'],
            ['PRM-37', 'DEFAULT', '30 jours', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-38', 'DEFAULT', '7 jours', ['value' => 7, 'unit' => 'jours'], 'draft'],
            ['PRM-39', 'DEFAULT', '90 jours', ['value' => 90, 'unit' => 'jours'], 'draft'],
            ['PRM-40', 'DEFAULT', 'Annuelle', ['value' => 'annuelle'], 'draft'],
            ['PRM-41', 'DEFAULT', '12 mois', ['value' => 12, 'unit' => 'mois'], 'draft'],
            ['PRM-42', 'DEFAULT', 'J-30', ['value' => 30, 'unit' => 'jours'], 'draft'],
            ['PRM-43', 'DEFAULT', '7 jours', ['value' => 7, 'unit' => 'jours'], 'draft'],
            ['PRM-44', 'DEFAULT', 'J-30', ['value' => 30, 'unit' => 'jours'], 'draft'],
        ];

        foreach ($params as [$prmCode, $valCode, $label, $valueJson, $status]) {
            $c += (int) $this->addValue($prmCode, $valCode, $label, $valueJson, $status, $date);
        }

        return $c;
    }
}
