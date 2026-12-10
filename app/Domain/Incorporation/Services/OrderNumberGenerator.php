<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Generateur de numero de commande SODECI (RG-F05).
 *
 * Pattern : CMD-YYYY-NNNN (annee 4 chiffres + numero sequentiel 4 chiffres)
 * Exemples : CMD-2026-0001, CMD-2026-0042
 *
 * La sequence redemarre chaque annee calendaire au 1er janvier.
 * Unicite stricte garantie par contrainte UNIQUE sur orders.order_number.
 */
class OrderNumberGenerator
{
    public function generate(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');

        return DB::transaction(function () use ($year) {
            $last = Order::where('order_number', 'like', "CMD-{$year}-%")
                ->orderByDesc('order_number')
                ->lockForUpdate()
                ->first();

            if (!$last) {
                return sprintf('CMD-%d-0001', $year);
            }

            $lastNum = (int) substr($last->order_number, -4);
            return sprintf('CMD-%d-%04d', $year, $lastNum + 1);
        });
    }
}
