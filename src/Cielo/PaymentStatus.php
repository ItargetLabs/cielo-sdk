<?php

declare(strict_types=1);

namespace CieloSdk;

enum PaymentStatus: int
{
    case NotFinished = 0;
    case Authorized = 1;
    case PaymentConfirmed = 2;
    case Denied = 3;
    case Voided = 10;
    case Refunded = 11;
    case Pending = 12;
    case Aborted = 13;
    case Scheduled = 20;

    public static function fromCode(int $status): self
    {
        return self::tryFrom($status) ?? self::NotFinished;
    }

    public function isApproved(): bool
    {
        return $this === self::Authorized || $this === self::PaymentConfirmed;
    }

    public function isCancelled(): bool
    {
        return $this === self::Voided || $this === self::Refunded || $this === self::Aborted;
    }
}
