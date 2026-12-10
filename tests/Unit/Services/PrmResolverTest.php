<?php

namespace Tests\Unit\Services;

use App\Domain\Incorporation\Services\PrmResolver;
use PHPUnit\Framework\TestCase;

class PrmResolverTest extends TestCase
{
    /**
     * Teste que les valeurs par defaut (fallback) tombent sur les hypotheses H5.
     */
    public function test_default_values_match_hypotheses(): void
    {
        $this->markTestSkipped('Necessite un bootstrap Laravel complet pour ReferentialResolver::raw() — valider via TestCase Laravel, pas PHPUnit pur.');
    }

    public function test_class_methods_exist(): void
    {
        $this->assertTrue(method_exists(PrmResolver::class, 'renewalDelayMonths'));
        $this->assertTrue(method_exists(PrmResolver::class, 'theoreticalUsageMonths'));
        $this->assertTrue(method_exists(PrmResolver::class, 'priceVarianceThresholdPercent'));
        $this->assertTrue(method_exists(PrmResolver::class, 'minComparativeOffers'));
        $this->assertTrue(method_exists(PrmResolver::class, 'photoMaxSizeMB'));
        $this->assertTrue(method_exists(PrmResolver::class, 'tvaPercent'));
    }
}
