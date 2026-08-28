<?php

declare(strict_types=1);

namespace CieloSdk\Query;

final class MerchantOrderQueryResponse
{
    /**
     * @param list<MerchantOrderPayment> $payments
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly int $reasonCode,
        public readonly string $reasonMessage,
        public readonly array $payments,
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        $payments = [];
        $items = $body['Payments'] ?? [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $paymentId = (string) ($item['PaymentId'] ?? '');
                if ($paymentId === '') {
                    continue;
                }

                $receivedDate = $item['ReceveidDate'] ?? $item['ReceivedDate'] ?? null;
                $payments[] = new MerchantOrderPayment(
                    paymentId: $paymentId,
                    receivedDate: is_string($receivedDate) && $receivedDate !== '' ? $receivedDate : null
                );
            }
        }

        return new self(
            reasonCode: (int) ($body['ReasonCode'] ?? 0),
            reasonMessage: (string) ($body['ReasonMessage'] ?? ''),
            payments: $payments,
            gatewayResponse: $body
        );
    }
}
