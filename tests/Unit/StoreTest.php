<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Environment;
use CieloSdk\Store;
use PHPUnit\Framework\TestCase;

final class StoreTest extends TestCase
{
    public function testGettersAndRequestId(): void
    {
        $store = new Store(
            'merchant-id',
            'merchant-key',
            Environment::sandbox(),
            'request-1'
        );

        $this->assertSame('merchant-id', $store->getMerchantId());
        $this->assertSame('merchant-key', $store->getMerchantKey());
        $this->assertTrue($store->getEnvironment()->isSandbox());
        $this->assertSame('request-1', $store->getRequestId());

        $store->setRequestId('request-2');
        $this->assertSame('request-2', $store->getRequestId());
    }
}
