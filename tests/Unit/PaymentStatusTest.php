<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\PaymentStatus;
use PHPUnit\Framework\TestCase;

final class PaymentStatusTest extends TestCase
{
    public function testFromCodeAndHelpers(): void
    {
        $this->assertSame(PaymentStatus::Authorized, PaymentStatus::fromCode(1));
        $this->assertSame(PaymentStatus::PaymentConfirmed, PaymentStatus::fromCode(2));
        $this->assertSame(PaymentStatus::NotFinished, PaymentStatus::fromCode(99));
        $this->assertTrue(PaymentStatus::Authorized->isApproved());
        $this->assertTrue(PaymentStatus::PaymentConfirmed->isApproved());
        $this->assertFalse(PaymentStatus::Denied->isApproved());
        $this->assertTrue(PaymentStatus::Voided->isCancelled());
        $this->assertTrue(PaymentStatus::Refunded->isCancelled());
        $this->assertTrue(PaymentStatus::Aborted->isCancelled());
    }
}
