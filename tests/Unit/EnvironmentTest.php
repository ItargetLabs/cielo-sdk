<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Environment;
use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testSandboxUrls(): void
    {
        $environment = Environment::sandbox();

        $this->assertSame('https://apisandbox.cieloecommerce.cielo.com.br/', $environment->getApiUrl());
        $this->assertSame('https://apiquerysandbox.cieloecommerce.cielo.com.br/', $environment->getQueryUrl());
        $this->assertTrue($environment->isSandbox());
    }

    public function testProductionUrls(): void
    {
        $environment = Environment::production();

        $this->assertSame('https://api.cieloecommerce.cielo.com.br/', $environment->getApiUrl());
        $this->assertSame('https://apiquery.cieloecommerce.cielo.com.br/', $environment->getQueryUrl());
        $this->assertFalse($environment->isSandbox());
    }

    public function testFromString(): void
    {
        $this->assertFalse(Environment::fromString('production')->isSandbox());
        $this->assertTrue(Environment::fromString('sandbox')->isSandbox());
        $this->assertTrue(Environment::fromString('unknown')->isSandbox());
    }
}
