<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F01 - Alignement strict sur le CDC PRIMA Phase 2 v1.0 (p.19-23).
 *
 * Correction des donnees Phase A :
 *   - contract_type = 'VSC' (Vehicule Sous Contrat) devient 'Contrat' (CDC p.19).
 *     Le CDC ne retient que Flotte / Contrat ; VSC etait une abreviation interne.
 *   - Les lignes marquees Pool mais avec un matricule renseigne : on force pool=false
 *     car l'exclusivite Matricule/Pool est desormais stricte (CDC p.19, note Beneficiaire).
 *
 * Migration non destructrice : les lignes avec VSC conservent leur matricule beneficiaire
 * (qui reste requis pour un Contrat avec un beneficiaire designe).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Migration des valeurs VSC -> Contrat (champ varchar, pas d'enum)
        DB::table('program_lines')
            ->where('contract_type', 'VSC')
            ->update(['contract_type' => 'Contrat']);

        // 2. Nettoyage incoherences Matricule + Pool (CDC : exclusivite stricte)
        //    Priorite au matricule : si matricule renseigne, Pool = false.
        DB::table('program_lines')
            ->where('beneficiary_pool', true)
            ->whereNotNull('beneficiary_matricule')
            ->where('beneficiary_matricule', '!=', '')
            ->update(['beneficiary_pool' => false]);
    }

    public function down(): void
    {
        // Rollback best-effort : on ne restaure pas le marqueur VSC (perte semantique)
        // car Contrat englobe correctement l'ancien VSC selon le CDC.
    }
};
