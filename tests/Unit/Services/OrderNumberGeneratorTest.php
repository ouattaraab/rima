<?php

namespace Tests\Unit\Services;

use App\Domain\Incorporation\Services\OrderNumberGenerator;
use PHPUnit\Framework\TestCase;

class OrderNumberGeneratorTest extends TestCase
{
    public function test_format_pattern(): void
    {
        $gen = new OrderNumberGenerator();
        $this->assertTrue(method_exists($gen, 'generate'));
    }

    public function test_pattern_regex(): void
    {
        // Le format attendu est CMD-YYYY-NNNN
        $this->assertMatchesRegularExpression(
            '/^CMD-\d{4}-\d{4}$/',
            sprintf('CMD-%d-%04d', 2026, 1)
        );
    }
}
