<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Cielo;
use PHPUnit\Framework\TestCase;

final class NotificationParserTest extends TestCase
{
    public function testParseStatusChangedNotification(): void
    {
        $parsed = Cielo::parseNotification([
            'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
            'ChangeType' => 1,
        ]);

        $this->assertSame('24bc8366-fc31-4d6c-8555-17049dd17125', $parsed['paymentId']);
        $this->assertNull($parsed['recurrentPaymentId']);
        $this->assertSame(1, $parsed['changeType']);
        $this->assertSame('status_changed', $parsed['changeTypeDescription']);
    }

    public function testParseRecurrenceNotification(): void
    {
        $parsed = Cielo::parseNotification([
            'RecurrentPaymentId' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
            'ChangeType' => 2,
        ]);

        $this->assertSame('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', $parsed['recurrentPaymentId']);
        $this->assertSame('recurrence_created', $parsed['changeTypeDescription']);
    }

    public function testParseUnknownChangeType(): void
    {
        $parsed = Cielo::parseNotification([
            'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
            'ChangeType' => 99,
        ]);

        $this->assertSame('unknown', $parsed['changeTypeDescription']);
    }
}
