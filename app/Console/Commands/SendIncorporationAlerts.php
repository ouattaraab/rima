<?php

namespace App\Console\Commands;

use App\Domain\Notification\Models\Notification;
use App\Domain\Notification\Services\IncorporationAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * F17 - MVP1 : commande quotidienne qui calcule puis dispatch les 4 alertes
 * du flux d'incorporation (budget, reception, fin de financement, immatriculation).
 *
 * Utilise la table `notifications` existante (user_id, type, title, message, data).
 * L'URL de deep-link est stockee dans `data->url` (le schema n'a pas de colonne url).
 *
 * Dedupe les alertes identiques (user_id + hash du body) sur une meme passe,
 * afin que le re-lancement du jour meme ne cree pas de doublons.
 */
class SendIncorporationAlerts extends Command
{
    protected $signature = 'alerts:incorporation {--dry-run : Affiche les alertes calculees sans ecrire en base}';

    protected $description = 'F17 - Calcule et envoie les notifications programmees du flux d\'incorporation.';

    public function handle(IncorporationAlertService $service): int
    {
        $rules = [
            'budget'                => ['method' => 'budgetAlerts',               'type' => 'incorporation.budget_upcoming'],
            'reception_overdue'     => ['method' => 'receptionOverdueAlerts',     'type' => 'incorporation.reception_overdue'],
            'financing_end'         => ['method' => 'financingEndAlerts',         'type' => 'incorporation.financing_ending'],
            'registration_pending'  => ['method' => 'registrationPendingAlerts',  'type' => 'incorporation.registration_pending'],
        ];

        $dryRun = (bool) $this->option('dry-run');
        $seen = [];
        $perRule = [];
        $totalQueued = 0;
        $totalWritten = 0;
        $rows = [];

        foreach ($rules as $key => $meta) {
            try {
                /** @var array<int,array{recipient_user_id:string,title:string,body:string,url:string}> $alerts */
                $alerts = $service->{$meta['method']}();
            } catch (\Throwable $e) {
                Log::error('[alerts:incorporation] regle '.$key.' en echec : '.$e->getMessage());
                $alerts = [];
            }

            $ruleQueued = 0;
            $ruleWritten = 0;

            foreach ($alerts as $alert) {
                $userId = $alert['recipient_user_id'] ?? null;
                $title  = (string) ($alert['title'] ?? '');
                $body   = (string) ($alert['body']  ?? '');
                $url    = (string) ($alert['url']   ?? '');

                if (!$userId || $body === '') {
                    continue;
                }

                $dedupeKey = $userId . '|' . md5($meta['type'] . '|' . $body);
                if (isset($seen[$dedupeKey])) {
                    continue;
                }
                $seen[$dedupeKey] = true;
                $ruleQueued++;
                $totalQueued++;

                $rows[] = [
                    'rule'       => $key,
                    'user_id'    => substr($userId, 0, 8) . '...',
                    'title'      => mb_strimwidth($title, 0, 50, '...'),
                    'body'       => mb_strimwidth($body, 0, 70, '...'),
                ];

                if ($dryRun) {
                    continue;
                }

                try {
                    Notification::create([
                        'user_id' => $userId,
                        'type'    => $meta['type'],
                        'title'   => mb_substr($title, 0, 200),
                        'message' => $body,
                        'data'    => [
                            'url'  => $url,
                            'rule' => $key,
                        ],
                    ]);
                    $ruleWritten++;
                    $totalWritten++;
                } catch (\Throwable $e) {
                    Log::warning('[alerts:incorporation] ecriture notification en echec : '.$e->getMessage(), [
                        'rule' => $key,
                        'user' => $userId,
                    ]);
                }
            }

            $perRule[$key] = ['queued' => $ruleQueued, 'written' => $ruleWritten];
            $this->line(sprintf(' - %-22s : %d alerte(s)', $key, $ruleQueued));
        }

        if ($dryRun) {
            if (empty($rows)) {
                $this->info('Aucune alerte a envoyer (dry-run).');
            } else {
                $this->newLine();
                $this->table(
                    ['Regle', 'Destinataire', 'Titre', 'Corps'],
                    $rows
                );
                $this->info('Total (dry-run) : ' . $totalQueued . ' alerte(s).');
            }
        } else {
            $this->info(sprintf('Total : %d alerte(s) calculee(s), %d ecrite(s).', $totalQueued, $totalWritten));
        }

        Log::info('[alerts:incorporation] execution terminee', [
            'dry_run'       => $dryRun,
            'total_queued'  => $totalQueued,
            'total_written' => $totalWritten,
            'per_rule'      => $perRule,
        ]);

        return self::SUCCESS;
    }
}
