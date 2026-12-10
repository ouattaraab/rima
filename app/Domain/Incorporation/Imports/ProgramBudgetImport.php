<?php

namespace App\Domain\Incorporation\Imports;

use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * F01 - Parsing du fichier Excel programme budgetaire DBCG.
 *
 * Format attendu (hypothese H1) : header ligne 1, 17 colonnes.
 * Le resultat est un tableau brut [ligne_num => [colonne => valeur]] que le
 * ProgramImportService traite ensuite pour appliquer les controles bloquants
 * CT-F01-01 a CT-F01-08 et les regles RG-F01-01 a RG-F01-12.
 */
class ProgramBudgetImport implements ToArray, WithHeadingRow, SkipsEmptyRows
{
    use Importable;

    public int $startRow = 2;
    public array $raw = [];

    public function headingRow(): int
    {
        return 1;
    }

    public function array(array $rows): void
    {
        $this->raw = $rows;
    }
}
