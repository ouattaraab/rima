<?php

namespace Tests\Feature\Mvp1;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use App\Domain\Referential\Services\ReferentialResolver;
use App\Domain\User\Models\Permission;
use App\Domain\User\Models\Role;
use App\Domain\User\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Phase2\PermissionsPhase2Seeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * MVP 1 - Smoke tests E2E du flux d'incorporation.
 *
 * Couvre :
 *  - L'integrite de la chaine de hash audit_logs (observer + commande)
 *  - L'acces de admin_sodeci aux pages d'index F01..F08 + F41/F42 + /incorporation
 *  - Le refus 403 d'un agent_cidec sur les modules SODECI-only (F05, F06)
 *  - La validation du format de fichier F01 (bloque les plain text)
 *  - L'atomicite du versionnage d'un referentiel F42 (nouvelle = active, ancienne = expired)
 *  - Le fallback du PrmResolver (defauts H5 quand la base est vide)
 *
 * Tous les tests heritent de RefreshDatabase (SQLite :memory:) et seme :
 *   - RolesAndPermissionsSeeder (permissions V1 + role agent_cidec)
 *   - PermissionsPhase2Seeder (permissions Phase 2, sync admin_sodeci)
 * Une permission legacy (dashboard.view) est accordee manuellement a
 * l'admin_sodeci de test car PermissionsPhase2Seeder la retire via syncPermissions().
 */
class IncorporationSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed permissions / roles for both V1 (agent_cidec) and Phase 2 (admin_sodeci Phase 2)
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(PermissionsPhase2Seeder::class);

        // Spatie caches roles/permissions in-memory across tests
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Fabrique un utilisateur, lui assigne un role et des permissions supplementaires.
     */
    private function makeUser(string $roleName, array $extraPermissions = []): User
    {
        $user = User::create([
            'username' => $roleName . '_' . uniqid(),
            'email' => $roleName . '_' . uniqid() . '@example.test',
            'password' => Hash::make('Password@2026!'),
            'first_name' => 'Smoke',
            'last_name' => ucfirst($roleName),
            'phone' => '+22500000000',
            'role' => $roleName,
            'organization' => str_contains($roleName, 'sodeci') ? 'SODECI' : 'CIDEC',
            'region' => 'Abidjan',
            'is_active' => true,
            'failed_login_attempts' => 0,
        ]);

        // Ensure role exists (RolesAndPermissionsSeeder creates admin_sodeci + agent_cidec)
        Role::findOrCreate($roleName, 'web');
        $user->assignRole($roleName);

        foreach ($extraPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user->fresh();
    }

    // -------------------------------------------------------------------------
    // 1. AUDIT CHAIN
    // -------------------------------------------------------------------------

    /**
     * L'observer AuditLogObserver doit chainer les hashes a l'insertion ;
     * la commande artisan audit:verify-chain --fix-missing doit rapporter OK.
     */
    public function test_audit_chain_verifies_after_seeder_run(): void
    {
        AuditLog::create([
            'action' => 'login',
            'entity_type' => 'auth',
            'entity_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'request_body' => ['test' => 1],
            'response_status' => 200,
            'source' => 'web',
        ]);

        AuditLog::create([
            'action' => 'create',
            'entity_type' => 'vehicle',
            'entity_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'request_body' => ['test' => 2],
            'response_status' => 201,
            'source' => 'web',
        ]);

        AuditLog::create([
            'action' => 'update',
            'entity_type' => 'vehicle',
            'entity_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'request_body' => ['test' => 3],
            'response_status' => 200,
            'source' => 'web',
        ]);

        $this->assertSame(3, AuditLog::count());

        // Chaque entree doit avoir previous_hash + current_hash renseignes par l'observer.
        foreach (AuditLog::orderBy('created_at')->get() as $entry) {
            $this->assertNotNull($entry->previous_hash, 'previous_hash doit etre rempli par observer');
            $this->assertNotNull($entry->current_hash, 'current_hash doit etre rempli par observer');
            $this->assertSame(64, strlen($entry->current_hash));
        }

        $exitCode = Artisan::call('audit:verify-chain', ['--fix-missing' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, "audit:verify-chain doit retourner SUCCESS. Output:\n" . $output);
        $this->assertStringContainsString('OK', $output, "La sortie doit contenir 'OK' (chaine integre).");
        $this->assertStringNotContainsString('ALERTE', $output, "Aucune alerte attendue sur une chaine fraiche.");
    }

    // -------------------------------------------------------------------------
    // 2. ADMIN_SODECI ACCESS
    // -------------------------------------------------------------------------

    /**
     * L'admin_sodeci doit pouvoir atteindre tous les index MVP1 (status 200).
     * dashboard.view est attribue manuellement au user car PermissionsPhase2Seeder
     * synchronise les permissions du role admin_sodeci en les reduisant aux Phase 2.
     */
    public function test_admin_sodeci_can_access_all_mvp1_modules(): void
    {
        // dashboard.view est une permission V1 utilisee par /incorporation
        $admin = $this->makeUser('admin_sodeci', ['dashboard.view']);

        $this->actingAs($admin, 'web');

        $modules = [
            '/f01',
            '/f02',
            '/f03',
            '/f04',
            '/f05',
            '/f06',
            '/f07',
            '/f08',
            '/f41',
            '/f42',
            '/incorporation',
        ];

        foreach ($modules as $route) {
            $response = $this->get($route);
            $this->assertSame(
                200,
                $response->status(),
                "Route {$route} attendue 200, recue {$response->status()}."
                    . ($response->status() >= 500 ? "\nException: " . ($response->exception?->getMessage() ?? 'n/a') : '')
            );
        }
    }

    // -------------------------------------------------------------------------
    // 3. AGENT_CIDEC FORBIDDEN
    // -------------------------------------------------------------------------

    /**
     * Un agent_cidec n'a ni order.view ni financing.view : il doit etre
     * refuse (403) sur les index F05 (lettres de commande) et F06 (financement).
     */
    public function test_agent_cidec_cannot_access_sodeci_only_modules(): void
    {
        $agent = $this->makeUser('agent_cidec');

        $this->actingAs($agent, 'web');

        $forbiddenRoutes = [
            '/f06', // financing.view requis
            '/f05', // order.view requis
        ];

        foreach ($forbiddenRoutes as $route) {
            $response = $this->get($route);
            $this->assertSame(
                403,
                $response->status(),
                "Route {$route} attendue 403 pour agent_cidec, recue {$response->status()}."
            );
        }
    }

    // -------------------------------------------------------------------------
    // 4. F01 IMPORT - MIME VALIDATION
    // -------------------------------------------------------------------------

    /**
     * L'upload d'un fichier texte sur /f01/import/preview doit echouer la
     * validation (mimes:xlsx,xls) et rediriger avec erreurs de session.
     */
    public function test_f01_import_validates_file_format(): void
    {
        $user = $this->makeUser('admin_sodeci', ['dashboard.view']);
        $this->actingAs($user, 'web');

        $wrongFile = UploadedFile::fake()->createWithContent(
            'programme.txt',
            "exercice;code\n2027;ABC\n"
        );

        // L'AuditLogMiddleware tente de serialiser le body a l'issue du POST ;
        // les UploadedFile ne sont pas JSON-serialisables -> on l'exclut ici,
        // car ce test ne cible que la validation du format de fichier.
        $this->withoutMiddleware(\App\Domain\Audit\Middleware\AuditLogMiddleware::class);

        $response = $this->from('/f01/import/form')->post('/f01/import/preview', [
            'exercise_year' => 2027,
            'file' => $wrongFile,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('file');
    }

    // -------------------------------------------------------------------------
    // 5. F42 - ATOMIC VERSION CREATION
    // -------------------------------------------------------------------------

    /**
     * Via ReferentialResolver::updateValue :
     *  - la nouvelle valeur est creee (status 'active' si effective_from = aujourd'hui)
     *  - l'ancienne valeur est cloturee (status 'expired', effective_to = veille)
     *  - un snapshot ReferentialValueVersion est historise
     */
    public function test_f42_referential_version_creation_is_atomic(): void
    {
        $catalog = Referential::create([
            'code' => 'PRM-TEST-01',
            'family' => 'PRM',
            'label' => 'Parametre de test',
            'description' => 'Reference utilisee par le smoke test',
            'owner_direction' => 'DBCG',
            'is_system' => false,
            'is_active' => true,
        ]);

        $original = ReferentialValue::create([
            'referential_id' => $catalog->id,
            'code' => 'PRM-TEST-01',
            'label' => 'Valeur initiale',
            'value_json' => ['value' => 10],
            'status' => 'active',
            'effective_from' => CarbonImmutable::today()->subYear()->toDateString(),
            'effective_to' => null,
            'motif' => 'Initialisation',
        ]);

        $newValue = ReferentialResolver::updateValue(
            currentValue: $original,
            newData: [
                'label' => 'Valeur revisee',
                'value_json' => ['value' => 20],
            ],
            motif: 'Hausse du parametre (smoke test)',
            effectiveFrom: CarbonImmutable::today()->toDateString(),
        );

        $original->refresh();
        $newValue->refresh();

        // Nouvelle version active
        $this->assertSame('active', $newValue->status, 'La nouvelle version doit etre active a sa prise d\'effet.');
        $this->assertSame($catalog->id, $newValue->referential_id);
        $this->assertSame(20, $newValue->value_json['value'] ?? null);

        // Ancienne version archivee / cloturee
        $this->assertSame('expired', $original->status, 'L\'ancienne version doit etre marquee expired.');
        $this->assertNotNull($original->effective_to, 'L\'ancienne version doit avoir une effective_to.');
        $this->assertTrue(
            CarbonImmutable::parse($original->effective_to)->lessThan(CarbonImmutable::parse($newValue->effective_from)),
            'effective_to de l\'ancienne doit precedent effective_from de la nouvelle.'
        );

        // Snapshot historique cree
        $this->assertSame(1, ReferentialValueVersion::where('referential_value_id', $original->id)->count());
    }

    // -------------------------------------------------------------------------
    // 6. PRM RESOLVER FALLBACK
    // -------------------------------------------------------------------------

    /**
     * Sans valeur persistee en base, PrmResolver doit renvoyer les defauts H5
     * documentes (PRM-01 = 12 mois, PRM-02 = 60 mois, PRM-05 = 10.0 %, ...).
     */
    public function test_prm_resolver_returns_default_when_param_missing(): void
    {
        $this->assertSame(
            0,
            ReferentialValue::count(),
            "Prerequis : aucune valeur referentielle ne doit etre presente pour tester le fallback."
        );

        $prm = app(PrmResolver::class);

        $this->assertSame(12, $prm->renewalDelayMonths(), 'PRM-01 defaut H5 = 12 mois.');
        $this->assertSame(60, $prm->theoreticalUsageMonths(), 'PRM-02 defaut H5 = 60 mois.');
        $this->assertSame(6, $prm->renewalAlertMonths(), 'PRM-03 defaut H5 = 6 mois.');
        $this->assertSame(10.0, $prm->priceVarianceThresholdPercent(), 'PRM-05 defaut H5 = 10 %.');
        $this->assertSame(3, $prm->minComparativeOffers(), 'PRM-06 defaut H5 = 3 offres.');
        $this->assertSame(5, $prm->photoMaxSizeMB(), 'PRM-11 defaut H5 = 5 Mo.');
    }
}
