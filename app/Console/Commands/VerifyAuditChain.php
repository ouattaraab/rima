<?php

namespace App\Console\Commands;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Console\Command;

/**
 * Phase 0 L1-08 : verifie l'integrite de la chaine de hash audit_logs.
 *
 * - Lit les audit_logs dans l'ordre d'insertion (created_at, id)
 * - Pour chaque enregistrement, recalcule current_hash a partir de previous_hash
 * - Signale toute divergence
 *
 * Usage :
 *   php artisan audit:verify-chain
 *   php artisan audit:verify-chain --fix-missing  (initialise previous/current_hash pour les lignes historiques)
 */
class VerifyAuditChain extends Command
{
    protected $signature = 'audit:verify-chain
        {--fix-missing : Initialise les hashes pour les entrees historiques sans hash}
        {--limit=0 : Verifier uniquement les N dernieres entrees (0 = toutes)}';

    protected $description = "Verifie l'integrite de la chaine de hash des audit_logs (Phase 0 L1-08)";

    public function handle(): int
    {
        $this->info('Debut de verification de la chaine audit_logs...');

        $query = AuditLog::query()->orderBy('created_at')->orderBy('id');
        $total = $query->count();

        if ($total === 0) {
            $this->warn('Aucun audit_log a verifier.');
            return self::SUCCESS;
        }

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $this->info("Limite : {$limit} dernieres entrees.");
            $query = AuditLog::query()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit);
        }

        $this->info("{$total} entrees total. Debut de la traversee...");
        $bar = $this->output->createProgressBar($limit > 0 ? min($limit, $total) : $total);
        $bar->start();

        $previousHash = AuditLog::GENESIS_HASH;
        $broken = [];
        $missing = [];
        $fixed = 0;

        $fixMissing = (bool) $this->option('fix-missing');

        $query->chunk(500, function ($chunk) use (&$previousHash, &$broken, &$missing, &$fixed, $fixMissing, $bar) {
            foreach ($chunk as $audit) {
                $expectedHash = $audit->computeCurrentHash($previousHash);

                if ($audit->previous_hash === null || $audit->current_hash === null) {
                    $missing[] = $audit->id;
                    if ($fixMissing) {
                        $audit->previous_hash = $previousHash;
                        $audit->current_hash = $expectedHash;
                        $audit->saveQuietly();
                        $fixed++;
                    }
                } elseif ($audit->previous_hash !== $previousHash || $audit->current_hash !== $expectedHash) {
                    $broken[] = [
                        'id' => $audit->id,
                        'created_at' => $audit->created_at?->toIso8601String(),
                        'expected_previous' => $previousHash,
                        'stored_previous' => $audit->previous_hash,
                        'expected_current' => $expectedHash,
                        'stored_current' => $audit->current_hash,
                    ];
                }

                $previousHash = $audit->current_hash ?? $expectedHash;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        if (count($missing) > 0) {
            $this->warn(count($missing) . ' entrees sans hash (historique anterieur a L1-08).');
            if ($fixMissing) {
                $this->info("→ {$fixed} entrees initialisees avec --fix-missing.");
            } else {
                $this->comment("→ Relance avec --fix-missing pour les initialiser.");
            }
        }

        if (count($broken) > 0) {
            $this->error('ALERTE : ' . count($broken) . ' divergences detectees dans la chaine !');
            foreach (array_slice($broken, 0, 10) as $b) {
                $this->line("  * {$b['id']} ({$b['created_at']}) : hash attendu {$b['expected_current']}, stocke {$b['stored_current']}");
            }
            if (count($broken) > 10) {
                $this->line('  ... et ' . (count($broken) - 10) . ' autres.');
            }
            return self::FAILURE;
        }

        $this->info('OK : chaine audit_logs integre.');
        return self::SUCCESS;
    }
}
