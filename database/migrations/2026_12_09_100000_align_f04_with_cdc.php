<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alignement F04 Sourcing sur le CDC Phase 2 v1.0 :
 *   - RG-F04-07 / CT-F04-05 : colonne `validated_quantity` (contrôle ≤ quantité programmée).
 *   - CT-F04-01 : colonne `change_motif_code` enum (3 motifs CDC) ; `change_motif` libre
 *     devient la notice longue éventuellement saisie en complément.
 *   - CT-F04-04 : `target_delivery_variance_days` déjà présent mais jamais écrit —
 *     ajoute juste un index pour faciliter les états d'écarts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sourcings', function (Blueprint $table) {
            // RG-F04-07 / CT-F04-05 : quantité validée en séance DLA-DCGFL-DBCG.
            // Doit être <= program_lines.quantity (contrôlé serveur).
            $table->unsignedInteger('validated_quantity')->nullable()->after('retained_price');

            // CT-F04-01 : code motif strict (3 valeurs CDC).
            // enum MySQL — si le code change ultérieurement, prévoir une migration de modification.
            $table->enum('change_motif_code', [
                'production_arretee',
                'disponibilite_insuffisante',
                'evolution_besoin',
            ])->nullable()->after('change_motif');

            // CT-F04-04 : facilité l'index sur les écarts > 0 (dépassements).
            $table->index('target_delivery_variance_days', 'idx_sourcings_delivery_variance');
        });
    }

    public function down(): void
    {
        Schema::table('sourcings', function (Blueprint $table) {
            $table->dropIndex('idx_sourcings_delivery_variance');
            $table->dropColumn(['validated_quantity', 'change_motif_code']);
        });
    }
};
