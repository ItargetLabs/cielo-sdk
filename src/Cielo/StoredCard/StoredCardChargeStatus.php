<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

use CieloSdk\PaymentStatus;

enum StoredCardChargeStatus: string
{
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PENDING = 'pending';
    case CANCELLED = 'cancelled';

    /**
     * Não finalizada (0) continua pendente: a Cielo ainda pode aprovar minutos depois.
     */
    public static function fromCielo(PaymentStatus $status): self
    {
        return match ($status) {
            PaymentStatus::PaymentConfirmed => self::APPROVED,
            PaymentStatus::Denied => self::REJECTED,
            PaymentStatus::Voided, PaymentStatus::Refunded, PaymentStatus::Aborted => self::CANCELLED,
            default => self::PENDING,
        };
    }
}
