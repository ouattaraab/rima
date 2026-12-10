<?php

namespace App\Console\Commands;

use App\Domain\Referential\Services\ReferentialResolver;
use Illuminate\Console\Command;

/**
 * F42 P0-3 : applique les transitions quotidiennes scheduled→active et active→expired.
 * Planifiée chaque jour à 00:05.
 */
class F42ApplyTransitions extends Command
{
    protected $signature = 'f42:apply-transitions';
    protected $description = 'F42 - Applique les transitions quotidiennes des valeurs référentielles (RG-F42-06).';

    public function handle(): int
    {
        $result = ReferentialResolver::applyDailyTransitions();
        $this->info("F42 transitions : {$result['activated']} activations, {$result['expired']} expirations.");
        return self::SUCCESS;
    }
}
