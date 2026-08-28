<?php

declare(strict_types=1);

namespace CieloSdk\Query;

final class MerchantOrderPayment
{
    public function __construct(
        public readonly string $paymentId,
        public readonly ?string $receivedDate = null
    ) {
    }
}
