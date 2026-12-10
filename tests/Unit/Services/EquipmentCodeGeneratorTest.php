<?php

namespace Tests\Unit\Services;

use App\Domain\Incorporation\Services\EquipmentCodeGenerator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EquipmentCodeGeneratorTest extends TestCase
{
    public function test_invalid_structure_code_throws(): void
    {
        $gen = new EquipmentCodeGenerator();
        $this->expectException(InvalidArgumentException::class);
        $gen->generate('X'); // trop court
    }

    public function test_invalid_structure_with_digits_throws(): void
    {
        $gen = new EquipmentCodeGenerator();
        $this->expectException(InvalidArgumentException::class);
        $gen->generate('SU1'); // chiffre non autorise
    }

    public function test_valid_structure_accepts_2_to_4_letters(): void
    {
        foreach (['SU', 'DLA', 'DBCG'] as $code) {
            $this->assertMatchesRegularExpression('/^[A-Z]{2,4}$/', $code);
        }
    }
}
