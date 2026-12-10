<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F05 — Alignement complet CDC PRIMA Phase 2.
 *
 * - Nouveau statut 'pending_dcgfl_signature' pour BPMN tripartite (P1-8).
 * - Index composite pour filtrage rapide des commandes en retard.
 * - validated_quantity sourcé dans order_lines pour CT-F05-02.
 */
return new class extends Migration {
    public function up(): void
    {
        // Ajout du statut pending_dcgfl_signature entre draft et sent (BPMN RG-F05-04)
        DB::statement("ALTER TABLE orders MODIFY status ENUM(
            'draft',
            'pending_dcgfl_signature',
            'sent',
            'ack_received',
            'delivered',
            'cancelled'
        ) NOT NULL DEFAULT 'draft'");

        if (!Schema::hasColumn('order_lines', 'validated_quantity_at_order')) {
            Schema::table('order_lines', function (Blueprint $table) {
                // Snapshot de la quantity validée F04 au moment de la création — contrôle CT-F05-02.
                $table->unsignedInteger('validated_quantity_at_order')->nullable()->after('quantity');
            });
        }

        if (!Schema::hasColumn('orders', 'dcgfl_signed_at')) {
            Schema::table('orders', function (Blueprint $table) {
                // Date de signature DCGFL de la pro forma (BPMN).
                $table->date('dcgfl_signed_at')->nullable()->after('status');
                $table->uuid('dcgfl_signed_by')->nullable()->after('dcgfl_signed_at');
            });
        }

        // Index pour alertes retard de livraison (CT-F05-05)
        Schema::table('orders', function (Blueprint $table) {
            if (!collect(Schema::getIndexes('orders'))->contains('name', 'orders_delivery_alert_idx')) {
                $table->index(['status', 'expected_delivery_date'], 'orders_delivery_alert_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_delivery_alert_idx');
            $table->dropColumn(['dcgfl_signed_at', 'dcgfl_signed_by']);
        });
        Schema::table('order_lines', function (Blueprint $table) {
            $table->dropColumn('validated_quantity_at_order');
        });
        DB::statement("ALTER TABLE orders MODIFY status ENUM(
            'draft','sent','ack_received','delivered','cancelled'
        ) NOT NULL DEFAULT 'draft'");
    }
};
