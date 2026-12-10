<?php

namespace Tests\Feature\F01;

use App\Domain\Incorporation\Services\ProgramImportService;
use Tests\TestCase;

class ProgramImportServiceTest extends TestCase
{
    public function test_expected_columns_contains_17_entries(): void
    {
        $this->assertCount(17, ProgramImportService::EXPECTED_COLUMNS);
        $this->assertContains('exercice', ProgramImportService::EXPECTED_COLUMNS);
        $this->assertContains('code_equipement', ProgramImportService::EXPECTED_COLUMNS);
        $this->assertContains('matricule_beneficiaire', ProgramImportService::EXPECTED_COLUMNS);
    }

    public function test_required_columns_is_subset_of_expected(): void
    {
        $diff = array_diff(ProgramImportService::REQUIRED_COLUMNS, ProgramImportService::EXPECTED_COLUMNS);
        $this->assertEmpty($diff, "Toutes les colonnes requises doivent figurer dans les colonnes attendues.");
    }
}
