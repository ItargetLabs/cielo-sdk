<?php

declare(strict_types=1);

namespace CieloSdk\Query;

use CieloSdk\CreditCard\CreditCardResponse;
use CieloSdk\PaymentStatus;

final class SaleResponse
{
    /**
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly string $merchantOrderId,
        public readonly CreditCardResponse $payment,
        public readonly array $customer = [],
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        $customer = is_array($body['Customer'] ?? null) ? $body['Customer'] : [];

        return new self(
            merchantOrderId: (string) ($body['MerchantOrderId'] ?? ''),
            payment: CreditCardResponse::fromApi($body),
            customer: $customer,
            gatewayResponse: $body
        );
    }

    public function getPaymentId(): string
    {
        return $this->payment->paymentId;
    }

    public function getTid(): string
    {
        return $this->payment->tid;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->payment->status;
    }
}
