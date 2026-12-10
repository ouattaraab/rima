<?php

namespace Database\Seeders\Phase2;

use App\Domain\User\Models\Permission;
use App\Domain\User\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 2 - Permissions Spatie + roles.
 * Idempotent : firstOrCreate pour permissions, syncPermissions pour roles.
 */
class PermissionsPhase2Seeder extends Seeder
{
    /**
     * Catalogue permissions Phase 2 (code => description).
     */
    private const PERMISSIONS = [
        'referential.view' => 'Voir les referentiels F42',
        'referential.manage' => 'Creer / modifier / desactiver referentiels et valeurs F42',
        'referential.propose' => 'Proposer une valeur referentielle pour sa direction (F42 P2-20, proprietaire metier)',
        'referential.import' => 'Importer un lot de valeurs referentielles (F42 P1-8)',
        'grid.view' => 'Voir la grille F41',
        'grid.manage' => 'Gestionnaire DLA : creer / modifier / activer / desactiver / substituer modeles F41',
        'grid.validate' => 'Validateur DLA : valider une grille soumise (RG-F41-02 separation 4-yeux)',
        'grid.delete' => 'Supprimer une grille brouillon ou un modele jamais rattache (RG-F41-08/10)',
        'program.view' => 'Voir les programmes budgetaires F01',
        'program.manage' => 'Importer / modifier / valider programmes F01',
        'program.validate' => 'Valider le programme F01 (DBCG)',
        'renewal.view' => 'Voir le dashboard de renouvellement F02',
        'renewal.manage' => 'Rapprocher / anticiper un renouvellement F02',
        'out_of_budget.view' => 'Voir les demandes hors budget F03',
        'out_of_budget.manage' => 'Creer / modifier une demande hors budget F03',
        'out_of_budget.validate_dbcg' => 'Validation DBCG d\'une demande hors budget F03',
        'out_of_budget.validate_dcgfl' => 'Validation DCGFL d\'une demande hors budget F03',
        'sourcing.view' => 'Voir les sourcings F04',
        'sourcing.manage' => 'Creer / modifier offres F04',
        'sourcing.validate' => 'Valider un sourcing F04 (validateur DLA, à l\'issue de la seance DLA-DCGFL-DBCG)',
        'sourcing.participate' => 'Siéger en séance de validation F04 (DLA, DCGFL, DBCG)',
        'order.view' => 'Voir les commandes F05',
        'order.manage' => 'Creer / modifier commandes F05',
        'order.sign' => 'Signer (uploader scan) une lettre de commande F05',
        'financing.view' => 'Voir les financements F06',
        'financing.manage' => 'Gerer financements F06 (fonds propres et credit-bail)',
        'delivery.view' => 'Voir les receptions F07',
        'delivery.manage' => 'Creer / modifier fiches reception F07',
        'delivery.validate' => 'Valider une fiche reception F07 (DLA)',
        'registration.view' => 'Voir les immatriculations F08',
        'registration.manage' => 'Creer / modifier immatriculations F08',
        'registration.verify_dbcg' => 'Verification DBCG d\'une plaque definitive F08',
        'photos.manage' => 'Uploader / gerer les photos F09',
        'audit.view' => 'Consulter audit logs',
        'audit.export' => 'Exporter audit logs',
    ];

    /**
     * Assignation permissions par role.
     * '*' = toutes les permissions. Suffixe '.view' pris en charge dynamiquement.
     */
    private function rolePermissions(): array
    {
        $all = array_keys(self::PERMISSIONS);
        $views = array_values(array_filter($all, fn ($p) => str_ends_with($p, '.view')));

        // BPMN F01 CDC p.19-23 : separation stricte Gestionnaire (manage) /
        // Validateur (validate). Le Gestionnaire ne peut pas valider ;
        // le Validateur ne peut pas editer en brouillon.
        $agentDbcg = [
            'program.view', 'program.manage',
            'renewal.view', 'renewal.manage',
            'out_of_budget.view', 'out_of_budget.manage',
            'grid.view',
            // RG-F04-05 : destinataire des notifications écarts F04 et siège en séance.
            'sourcing.view', 'sourcing.participate',
        ];
        $validateurDbcg = [
            'program.view',
            'program.validate',
            'renewal.view',
            'out_of_budget.view', 'out_of_budget.validate_dbcg',
            'registration.view', 'registration.verify_dbcg',
            'grid.view',
            // RG-F04-05 / notif #1 : destinataire décision validation F04 et siège en séance.
            'sourcing.view', 'sourcing.participate',
        ];

        // CDC §F41 p.? : DLA est proprietaire de la grille.
        // Gestionnaire (agent_dla) : cree, modifie, active, desactive, substitue, soumet a validation.
        // Validateur (validateur_dla) : valide une grille soumise (RG-F41-02 separation 4-yeux).
        $agentDla = [
            'sourcing.view', 'sourcing.manage', 'sourcing.participate',
            'order.view', 'order.manage',
            'delivery.view', 'delivery.manage',
            'registration.view', 'registration.manage',
            'photos.manage',
            'grid.view', 'grid.manage', 'grid.delete',
            // Destinataire de la notification F01 (BPMN p.23)
            'program.view',
        ];
        $validateurDla = array_merge($agentDla, [
            'sourcing.validate',
            'delivery.validate',
            'order.sign',
            'grid.validate',
        ]);

        return [
            'admin_sodeci' => $all,
            'admin_fonctionnel' => [
                'referential.view', 'referential.manage', 'referential.import', 'referential.propose',
                'grid.view', 'grid.manage', 'grid.validate', 'grid.delete',
                'audit.view', 'audit.export',
            ],
            'agent_dbcg' => $agentDbcg,
            'validateur_dbcg' => $validateurDbcg,
            'agent_dla' => $agentDla,
            'validateur_dla' => $validateurDla,
            'agent_dfc' => [
                'financing.view', 'financing.manage',
                'order.view',
                // Destinataire de la notification F01
                'program.view',
            ],
            'validateur_dfc' => [
                'financing.view', 'financing.manage',
                'order.view',
                'program.view',
            ],
            'agent_dcgfl' => [
                'out_of_budget.view', 'out_of_budget.validate_dcgfl',
                'program.view',
                'sourcing.view', 'sourcing.participate',
            ],
            'validateur_dcgfl' => [
                'out_of_budget.view', 'out_of_budget.validate_dcgfl',
                'program.view',
                'sourcing.view', 'sourcing.participate',
            ],
            // F42 P2-20 : proprietaires metier peuvent proposer une valeur F42 pour leur direction.
            // Admin_fonctionnel (ou admin_sodeci) valide/entre en vigueur.
            'consultation' => array_merge($views, ['audit.view']),
        ];
    }

    private function augmentWithReferentialPropose(array $base): array
    {
        // Appele depuis run() pour ajouter `referential.view` + `referential.propose`
        // aux agents de chaque direction proprietaire metier.
        foreach (['agent_dla', 'agent_dbcg', 'agent_dfc', 'agent_dcgfl'] as $r) {
            if (isset($base[$r])) {
                $base[$r] = array_values(array_unique(array_merge(
                    $base[$r],
                    ['referential.view', 'referential.propose']
                )));
            }
        }
        return $base;
    }

    public function run(): void
    {
        $guard = 'web';
        $createdPerms = 0;
        $existingPerms = 0;

        foreach (self::PERMISSIONS as $name => $description) {
            $perm = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                []
            );
            if ($perm->wasRecentlyCreated) {
                $createdPerms++;
            } else {
                $existingPerms++;
            }
        }

        $this->command?->info("Permissions : {$createdPerms} creees, {$existingPerms} deja presentes.");

        $rolesTouched = [];

        // BPMN F01 p.19-23 : separation stricte. On revoque explicitement
        // program.manage sur les validateurs, au cas ou un ancien seeder leur
        // aurait octroye ce droit (Phase A).
        $strictRevocations = [
            'validateur_dbcg' => ['program.manage'],
            // RG-F41-02 : le validateur DLA ne peut pas editer la grille,
            // seulement la valider (separation stricte 4-yeux).
            'validateur_dla' => ['grid.manage', 'grid.delete'],
        ];

        $rolePerms = $this->augmentWithReferentialPropose($this->rolePermissions());

        foreach ($rolePerms as $roleName => $permissionNames) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => $guard],
                []
            );
            foreach (array_unique($permissionNames) as $permName) {
                if (!$role->hasPermissionTo($permName, $guard)) {
                    $role->givePermissionTo($permName);
                }
            }
            foreach ($strictRevocations[$roleName] ?? [] as $permToRevoke) {
                if ($role->hasPermissionTo($permToRevoke, $guard)) {
                    $role->revokePermissionTo($permToRevoke);
                }
            }
            $rolesTouched[$roleName] = $role->permissions()->count();
        }

        foreach ($rolesTouched as $role => $count) {
            $this->command?->info("  - {$role} : {$count} permissions");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
