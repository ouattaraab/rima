<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\ProgramLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generateur de code equipement SODECI (RG-F01-04).
 *
 * Pattern : YY + STRUCTURE (2-3 lettres) + NNN
 * Exemples : 26SUDA01, 26DLA042, 26DBCG003
 *
 * Unicite verifiee contre program_lines.equipment_code (toutes origines : budget + hors budget).
 * Les codes provisoires (equipment_code_provisional=true) ne sont pas pris en compte
 * dans le calcul du prochain numero (RG-F01-12).
 */
class EquipmentCodeGenerator
{
    public function generate(string $structureCode, bool $provisional = false): string
    {
        $structureCode = strtoupper(trim($structureCode));
        if (!preg_match('/^[A-Z]{2,4}$/', $structureCode)) {
            throw new InvalidArgumentException(
                "Code structure invalide : '{$structureCode}' (attendu 2-4 lettres majuscules)"
            );
        }

        $yearSuffix = substr(date('Y'), -2);
        $prefix = $yearSuffix . $structureCode;

        if ($provisional) {
            return $this->generateProvisional($prefix);
        }

        return DB::transaction(function () use ($prefix) {
            $lastCode = ProgramLine::where('equipment_code', 'like', "{$prefix}%")
                ->where('equipment_code_provisional', false)
                ->orderByDesc('equipment_code')
                ->lockForUpdate()
                ->value('equipment_code');

            $nextNumber = 1;
            if ($lastCode) {
                $tail = substr($lastCode, strlen($prefix));
                $nextNumber = ((int) $tail) + 1;
            }

            return sprintf('%s%02d', $prefix, $nextNumber);
        });
    }

    /**
     * Code provisoire : prefixe PROV- pour eviter collision avec les definitifs.
     * Format : PROV-YYSTRUCT-TIMESTAMP
     */
    protected function generateProvisional(string $prefix): string
    {
        $ts = substr((string) now()->getTimestamp(), -6);
        return "PROV-{$prefix}-{$ts}";
    }

    /**
     * Teste la disponibilite d'un code (pour code saisi manuellement).
     */
    public function isAvailable(string $code): bool
    {
        return !ProgramLine::where('equipment_code', $code)->exists();
    }
}
