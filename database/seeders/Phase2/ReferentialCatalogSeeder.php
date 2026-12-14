<?php

namespace Database\Seeders\Phase2;

use App\Domain\Referential\Models\Referential;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * F42 - Catalogue des referentiels Phase 2.
 * Cree les 115 entrees de la table `referentials` (une par code :
 * ORG-01 a ORG-07, VEH-01 a VEH-10, STA-01 a STA-13, BUD-01 a BUD-09,
 * PAR-01 a PAR-07, MOT-01 a MOT-15, RGL-01 a RGL-10, PRM-01 a PRM-44).
 *
 * Source : docs/CDC_DONNEES_REFERENCE.md §1 (libelles exacts du CDC).
 * Idempotent : updateOrCreate sur `code`.
 */
class ReferentialCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $catalog = $this->catalog();
            foreach ($catalog as $item) {
                Referential::updateOrCreate(
                    ['code' => $item['code']],
                    [
                        'family' => $item['family'],
                        'label' => $item['label'],
                        'description' => $item['description'] ?? null,
                        'owner_direction' => $item['owner'] ?? null,
                        'is_system' => $item['system'] ?? false,
                        'is_active' => true,
                    ]
                );
            }
            $this->command?->info('Catalogue referentiels : ' . count($catalog) . ' entrees creees/mises a jour.');
        });
    }

    private function catalog(): array
    {
        return array_merge(
            $this->orgCatalog(),
            $this->vehCatalog(),
            $this->staCatalog(),
            $this->budCatalog(),
            $this->parCatalog(),
            $this->motCatalog(),
            $this->rglCatalog(),
            $this->prmCatalog(),
        );
    }

    private function orgCatalog(): array
    {
        return [
            ['code' => 'ORG-01', 'family' => 'ORG', 'label' => 'Directions et structures', 'owner' => 'DBCG', 'description' => "Directions et services d'affectation des vehicules"],
            ['code' => 'ORG-02', 'family' => 'ORG', 'label' => 'Exploitations', 'owner' => 'DBCG', 'description' => 'Exploitations rattachees aux directions'],
            ['code' => 'ORG-03', 'family' => 'ORG', 'label' => "Centres d'imputation (CI)", 'owner' => 'DBCG', 'description' => 'CI rattaches aux structures ; imputation et refacturation'],
            ['code' => 'ORG-04', 'family' => 'ORG', 'label' => 'Codes direction Equipement', 'owner' => 'DBCG', 'description' => 'Code utilise dans le code equipement (ex. SUD)'],
            ['code' => 'ORG-05', 'family' => 'ORG', 'label' => 'Sites et lieux', 'owner' => 'DLA', 'description' => "DLA Adjame, CMEAU, garage SIVE, depot carburant d'Adjame"],
            ['code' => 'ORG-06', 'family' => 'ORG', 'label' => 'Profils et roles', 'owner' => 'DTD', 'description' => 'Gestionnaire et Validateur DBCG / DFC / DLA ; DCGFL ; DG ; DL / Achats ; Paie ; DAS GS2E ; Exploitant ; Administrateur', 'system' => true],
            ['code' => 'ORG-07', 'family' => 'ORG', 'label' => "Correspondants d'exploitation", 'owner' => 'DBCG', 'description' => 'Point focal, validateur, responsable des vehicules pool'],
            // Phase B / Migration legacy -> F42
            ['code' => 'ORG-08', 'family' => 'ORG', 'label' => 'Directions (legacy)', 'owner' => 'DBCG', 'description' => "Directions SODECI. Source : table legacy 'directions'."],
            ['code' => 'ORG-09', 'family' => 'ORG', 'label' => 'Structures (legacy)', 'owner' => 'DBCG', 'description' => "Structures / services rattaches a une direction (scope_json.direction_code). Source : table legacy 'structures'."],
        ];
    }

    private function vehCatalog(): array
    {
        return [
            ['code' => 'VEH-01', 'family' => 'VEH', 'label' => 'Nature', 'owner' => 'DLA', 'description' => 'Vehicule ; Moto'],
            ['code' => 'VEH-02', 'family' => 'VEH', 'label' => 'Categorie', 'owner' => 'DLA', 'description' => 'Berline, pick-up, SUV, utilitaire, moto...'],
            ['code' => 'VEH-03', 'family' => 'VEH', 'label' => 'Type de contrat', 'owner' => 'DLA', 'description' => 'Flotte ; Contrat (VSC) ; Flotte DG'],
            ['code' => 'VEH-04', 'family' => 'VEH', 'label' => "Type d'affectation", 'owner' => 'DLA', 'description' => 'Nominative ; Pool'],
            ['code' => 'VEH-05', 'family' => 'VEH', 'label' => 'Usage / niveau de dotation', 'owner' => 'DLA', 'description' => "Type d'usage ou de beneficiaire auquel un modele est destine"],
            ['code' => 'VEH-06', 'family' => 'VEH', 'label' => 'Energie / carburant', 'owner' => 'DLA', 'description' => 'Liste des energies et types de carburant'],
            ['code' => 'VEH-07', 'family' => 'VEH', 'label' => 'Boite de vitesses / transmission', 'owner' => 'DLA', 'description' => 'Liste des valeurs'],
            ['code' => 'VEH-08', 'family' => 'VEH', 'label' => 'Dotation de bord', 'owner' => 'DLA', 'description' => 'Cles, roue de secours, cric, triangle, extincteur, trousse de secours, arceaux, equipements speciaux'],
            ['code' => 'VEH-09', 'family' => 'VEH', 'label' => 'Pieces administratives', 'owner' => 'DLA', 'description' => 'Carte grise, immatriculation provisoire, attestation assurance, visite technique, vignette, certificat conformite, BL, carnet garantie'],
            ['code' => 'VEH-10', 'family' => 'VEH', 'label' => "Format d'immatriculation", 'owner' => 'DLA', 'description' => 'Formats provisoire et definitif'],
            // Phase B / Migration legacy -> F42 (TACHE 190)
            ['code' => 'VEH-11', 'family' => 'VEH', 'label' => 'Marques', 'owner' => 'DLA', 'description' => "Marques des vehicules et motos (Toyota, Peugeot, Yamaha...). Source : table legacy 'brands' synchronisee automatiquement."],
            ['code' => 'VEH-12', 'family' => 'VEH', 'label' => 'Modeles de vehicule', 'owner' => 'DLA', 'description' => "Modeles rattaches a une marque (scope_json.brand_code). Source : table legacy 'vehicle_models'."],
            ['code' => 'VEH-13', 'family' => 'VEH', 'label' => 'Couleurs', 'owner' => 'DLA', 'description' => "Couleurs des vehicules. Source : table legacy 'colors'."],
            ['code' => 'VEH-14', 'family' => 'VEH', 'label' => 'Type de vehicule (legacy)', 'owner' => 'DLA', 'description' => "Auto / Moto - distinct de VEH-01 Nature. Source : table legacy 'vehicle_types'."],
        ];
    }

    private function staCatalog(): array
    {
        return [
            ['code' => 'STA-01', 'family' => 'STA', 'label' => 'Statuts du vehicule', 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-02', 'family' => 'STA', 'label' => 'Tags du vehicule', 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-03', 'family' => 'STA', 'label' => 'Statut de financement', 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-04', 'family' => 'STA', 'label' => 'Etats du gage', 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-05', 'family' => 'STA', 'label' => "Etats d'une demande hors budget", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-06', 'family' => 'STA', 'label' => "Etats d'une demande d'assurance", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-07', 'family' => 'STA', 'label' => "Etats d'une demande de location", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-08', 'family' => 'STA', 'label' => "Etats d'une intervention de maintenance", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-09', 'family' => 'STA', 'label' => "Etats du suivi d'un sinistre", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-10', 'family' => 'STA', 'label' => "Etats d'une amende", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-11', 'family' => 'STA', 'label' => "Etats d'une demande d'exploitant", 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-12', 'family' => 'STA', 'label' => 'Etats de la grille et des modeles', 'owner' => 'DTD', 'system' => true],
            ['code' => 'STA-13', 'family' => 'STA', 'label' => "Etats d'une valeur de reference", 'owner' => 'DTD', 'system' => true],
        ];
    }

    private function budCatalog(): array
    {
        return [
            ['code' => 'BUD-01', 'family' => 'BUD', 'label' => 'Exercice budgetaire', 'owner' => 'DBCG', 'description' => 'AAAA'],
            ['code' => 'BUD-02', 'family' => 'BUD', 'label' => 'Type de besoin', 'owner' => 'DBCG', 'description' => 'Renouvellement ; Extension'],
            ['code' => 'BUD-03', 'family' => 'BUD', 'label' => 'Origine du besoin', 'owner' => 'DBCG', 'description' => 'Budget ; Hors budget'],
            ['code' => 'BUD-04', 'family' => 'BUD', 'label' => 'Nature du besoin hors budget', 'owner' => 'DBCG', 'description' => 'Renouvellement anticipe ; Extension non budgetisee'],
            ['code' => 'BUD-05', 'family' => 'BUD', 'label' => 'Motifs hors budget', 'owner' => 'DBCG', 'description' => 'Sinistre, defaillance technique, situation particuliere, nomination, projet, besoin operationnel nouveau'],
            ['code' => 'BUD-06', 'family' => 'BUD', 'label' => 'Pieces obligatoires hors budget', 'owner' => 'DBCG', 'description' => 'Par cas : toute demande, sinistre, defaillance, nomination, projet'],
            ['code' => 'BUD-07', 'family' => 'BUD', 'label' => 'Regle du code equipement', 'owner' => 'DBCG', 'description' => "Annee (2) + code direction + type d'immo + n° d'ordre (+ sous-n° motos) Ex : 26SUDA01"],
            ['code' => 'BUD-08', 'family' => 'BUD', 'label' => "Types d'immobilisation", 'owner' => 'DBCG', 'description' => 'Lettre du code equipement (ex. A)'],
            ['code' => 'BUD-09', 'family' => 'BUD', 'label' => 'Prefixes du code immo DBCG', 'owner' => 'DBCG', 'description' => '111 : contrat 4 ans ; 112 : contrat 5 ans ; 102 : flotte ; 101 : flotte DG'],
        ];
    }

    private function parCatalog(): array
    {
        return [
            ['code' => 'PAR-01', 'family' => 'PAR', 'label' => 'Concessionnaires', 'owner' => 'DLA', 'description' => 'Fournisseurs de vehicules et motos'],
            ['code' => 'PAR-02', 'family' => 'PAR', 'label' => 'Banques / credit-bailleurs', 'owner' => 'DFC', 'description' => 'Banques attribuees aux commandes en credit-bail'],
            ['code' => 'PAR-03', 'family' => 'PAR', 'label' => 'Prestataires telematique', 'owner' => 'DLA', 'description' => 'Prestataires de pose et de test des balises GPS'],
            ['code' => 'PAR-04', 'family' => 'PAR', 'label' => 'Prestataires de location agrees', 'owner' => 'DLA', 'description' => 'Prestataires et bordereau de prix (cout journalier)'],
            ['code' => 'PAR-05', 'family' => 'PAR', 'label' => 'Garages referencies', 'owner' => 'DLA', 'description' => 'Garage SIVE, concessionnaires, garages agrees'],
            ['code' => 'PAR-06', 'family' => 'PAR', 'label' => 'Assureur, courtier, experts', 'owner' => 'DAS', 'description' => "Partenaires de l'assurance et des sinistres"],
            ['code' => 'PAR-07', 'family' => 'PAR', 'label' => 'Emetteur des amendes', 'owner' => 'DFC', 'description' => 'CGIM (fichier des infractions de videoverbalisation)'],
        ];
    }

    private function motCatalog(): array
    {
        return [
            ['code' => 'MOT-01', 'family' => 'MOT', 'label' => 'Mode de financement', 'owner' => 'DFC', 'description' => 'Fonds propres ; Credit-bail'],
            ['code' => 'MOT-02', 'family' => 'MOT', 'label' => 'Motifs de derogation au financement', 'owner' => 'DFC', 'description' => 'Liste a definir'],
            ['code' => 'MOT-03', 'family' => 'MOT', 'label' => 'Motifs de changement ou substitution de modele', 'owner' => 'DLA', 'description' => 'Arret production, disponibilite insuffisante, evolution besoin, autre'],
            ['code' => 'MOT-04', 'family' => 'MOT', 'label' => "Motifs de changement d'immatriculation", 'owner' => 'DLA', 'description' => 'Provisoire -> definitive, re-immatriculation, perte des plaques'],
            ['code' => 'MOT-05', 'family' => 'MOT', 'label' => 'Motifs de reaffectation', 'owner' => 'DBCG', 'description' => 'Liste a definir'],
            ['code' => 'MOT-06', 'family' => 'MOT', 'label' => 'Types de location', 'owner' => 'DLA', 'description' => 'Interne ; Externe'],
            ['code' => 'MOT-07', 'family' => 'MOT', 'label' => 'Types de maintenance', 'owner' => 'DLA', 'description' => 'Panne, accident, preventif'],
            ['code' => 'MOT-08', 'family' => 'MOT', 'label' => "Types de garantie d'assurance", 'owner' => 'DAS', 'description' => 'Basique ; Tous risques'],
            ['code' => 'MOT-09', 'family' => 'MOT', 'label' => "Prise en charge d'un sinistre", 'owner' => 'DAS', 'description' => 'Assureur, beneficiaire, SODECI'],
            ['code' => 'MOT-10', 'family' => 'MOT', 'label' => "Decisions d'orientation", 'owner' => 'DLA', 'description' => 'Maintien (affectation ou pool) ; Reforme'],
            ['code' => 'MOT-11', 'family' => 'MOT', 'label' => 'Modes de cession', 'owner' => 'DLA', 'description' => 'Commission de vente ; decision DG ; cession contractuelle (VSC)'],
            ['code' => 'MOT-12', 'family' => 'MOT', 'label' => "Types d'ecarts d'assurance", 'owner' => 'DAS', 'description' => 'Absent Webrisk/assureur ; divergence immatriculation ou chassis ; MES non prise en compte ; autre'],
            ['code' => 'MOT-13', 'family' => 'MOT', 'label' => "Types d'anomalies de videoverbalisation", 'owner' => 'DFC', 'description' => 'Donnees manquantes, immatriculation inconnue, vehicule sorti, doublon'],
            ['code' => 'MOT-14', 'family' => 'MOT', 'label' => "Types de demandes d'exploitant", 'owner' => 'DLA', 'description' => 'Piece administrative, immatriculation, modification fiche, sinistre, location, maintenance, carburant'],
            ['code' => 'MOT-15', 'family' => 'MOT', 'label' => "Motifs de correction, annulation et reouverture", 'owner' => 'DTD', 'description' => 'Liste a definir'],
        ];
    }

    private function rglCatalog(): array
    {
        return [
            ['code' => 'RGL-01', 'family' => 'RGL', 'label' => 'Financement par defaut selon la nature', 'owner' => 'DFC', 'description' => 'Vehicules : credit-bail. Motos : fonds propres. Derogation motivee'],
            ['code' => 'RGL-02', 'family' => 'RGL', 'label' => 'Documents obligatoires a la reception', 'owner' => 'DLA', 'description' => 'Checklist par categorie de vehicule'],
            ['code' => 'RGL-03', 'family' => 'RGL', 'label' => 'Vues photographiques obligatoires', 'owner' => 'DLA', 'description' => 'Par nature et par etape : reception, remise, restitution, reaffectation, expertise, enlevement, immatriculation'],
            ['code' => 'RGL-04', 'family' => 'RGL', 'label' => 'Eligibilite a la balise GPS', 'owner' => 'DLA', 'description' => 'Regle par categorie et usage'],
            ['code' => 'RGL-05', 'family' => 'RGL', 'label' => "Checklist de cloture de l'incorporation", 'owner' => 'DLA', 'description' => 'Blocs et criticite (bloquant / alerte)'],
            ['code' => 'RGL-06', 'family' => 'RGL', 'label' => 'Eligibilite a la maintenance', 'owner' => 'DLA', 'description' => 'Vehicules flotte ; entretien vehicules contrat a la charge du beneficiaire'],
            ['code' => 'RGL-07', 'family' => 'RGL', 'label' => 'Checklist de cloture de la sortie', 'owner' => 'DLA', 'description' => 'Blocs comptable, financier, juridique, operationnel, assurance'],
            ['code' => 'RGL-08', 'family' => 'RGL', 'label' => "Pieces obligatoires par type de demande d'exploitant", 'owner' => 'DLA', 'description' => 'Liste par type de demande'],
            ['code' => 'RGL-09', 'family' => 'RGL', 'label' => 'Acteur responsable par type de donnee', 'owner' => 'DBCG', 'description' => 'DLA : operationnel. DBCG : affectation et codification'],
            ['code' => 'RGL-10', 'family' => 'RGL', 'label' => 'Destinataires des notifications et alertes', 'owner' => 'DTD', 'description' => 'Par evenement, selon tableaux fonctionnels'],
        ];
    }

    private function prmCatalog(): array
    {
        $prms = [
            ['PRM-01', 'Alerte commande non engagee avant la date cible', 'DBCG'],
            ['PRM-02', "Duree theorique d'utilisation (par direction et type de contrat)", 'DBCG'],
            ['PRM-03', "Horizon d'alerte de renouvellement", 'DBCG'],
            ['PRM-04', "Delai de decision d'une demande hors budget", 'DBCG'],
            ['PRM-05', 'Seuil de depassement du prix budgetaire', 'DLA'],
            ['PRM-06', "Nombre minimal d'offres comparatives", 'DLA'],
            ['PRM-07', "Delai de reception de l'accuse de commande", 'DLA'],
            ['PRM-08', 'Periodicite du point des commandes a la DL', 'DFC'],
            ['PRM-09', "Alerte d'expiration de l'immatriculation provisoire", 'DLA'],
            ['PRM-10', "Delai du controle DBCG de l'immatriculation definitive", 'DBCG'],
            ['PRM-11', 'Format, taille et resolution des photos', 'DLA'],
            ['PRM-12', "Delai de creation de l'immo DFC apres le fait generateur", 'DFC'],
            ['PRM-13', 'Ecart tolere entre date reelle et date comptable', 'DFC'],
            ['PRM-14', "Delai d'obtention de l'attestation d'assurance", 'DAS'],
            ['PRM-15', "Alerte de fin de couverture d'assurance", 'DAS'],
            ['PRM-16', "Delai de cloture du dossier d'incorporation", 'DLA'],
            ['PRM-17', 'Alerte de fin de financement credit-bail', 'DFC'],
            ['PRM-18', "Delai d'obtention de la mainlevee", 'DFC'],
            ['PRM-19', 'Delai de decision sur une demande de location', 'DLA'],
            ['PRM-20', "Delai de depot d'une demande de location", 'DLA'],
            ['PRM-21', 'Alerte de fin de location', 'DLA'],
            ['PRM-22', "Validite d'une autorisation carburant (flotte)", 'DLA'],
            ['PRM-23', 'Capacite du reservoir', 'DLA'],
            ['PRM-24', 'Seuil de prises de carburant repetees', 'DLA'],
            ['PRM-25', 'Delai de saisie des souches', 'DLA'],
            ['PRM-26', 'Seuil de decision sur un devis de maintenance', 'DLA'],
            ['PRM-27', "Plan d'entretien preventif (par modele)", 'DLA'],
            ['PRM-28', 'Periodicite de la visite technique (par type de vehicule)', 'DLA'],
            ['PRM-29', 'Immobilisation maximale en maintenance', 'DLA'],
            ['PRM-30', 'Seuil de pannes repetees', 'DLA'],
            ['PRM-31', 'Lancement de la campagne de renouvellement des assurances', 'DAS'],
            ['PRM-32', "Delai de saisie d'un sinistre dans Webrisk", 'DAS'],
            ['PRM-33', 'Immobilisation maximale apres sinistre', 'DLA'],
            ['PRM-34', 'Seuil de sinistres repetes', 'DLA'],
            ['PRM-35', 'Delai de retour sur une amende', 'DFC'],
            ['PRM-36', "Delai d'examen SIVE apres restitution", 'DLA'],
            ['PRM-37', 'Delai de preuve de mutation', 'DLA'],
            ['PRM-38', 'Delai de desactivation des services', 'DLA'],
            ['PRM-39', 'Duree maximale au statut En sortie', 'DLA'],
            ['PRM-40', 'Periodicite de revision de la grille des vehicules', 'DLA'],
            ['PRM-41', 'Duree de validite des prix de reference', 'DLA'],
            ['PRM-42', 'Alerte d echeance des pieces administratives', 'DLA'],
            ['PRM-43', 'Delai de reponse aux demandes des exploitants', 'DLA'],
            ['PRM-44', "Alerte de fin d'effet d'une valeur de reference", 'DTD'],
        ];

        $out = [];
        foreach ($prms as [$code, $label, $owner]) {
            $out[] = [
                'code' => $code,
                'family' => 'PRM',
                'label' => $label,
                'owner' => $owner,
            ];
        }
        return $out;
    }
}
