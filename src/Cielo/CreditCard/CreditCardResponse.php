<?php

declare(strict_types=1);

namespace CieloSdk\CreditCard;

use CieloSdk\PaymentStatus;

final class CreditCardResponse
{
    /**
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly string $paymentId,
        public readonly string $tid,
        public readonly PaymentStatus $status,
        public readonly int $amount,
        public readonly string $merchantOrderId,
        public readonly ?string $proofOfSale = null,
        public readonly ?string $authorizationCode = null,
        public readonly ?string $returnCode = null,
        public readonly ?string $returnMessage = null,
        public readonly ?string $sentOrderId = null,
        public readonly ?int $capturedAmount = null,
        public readonly ?int $installments = null,
        public readonly ?string $cardToken = null,
        public readonly ?string $currency = null,
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        $payment = is_array($body['Payment'] ?? null) ? $body['Payment'] : $body;
        $creditCard = is_array($payment['CreditCard'] ?? null) ? $payment['CreditCard'] : [];
        $statusCode = (int) ($payment['Status'] ?? 0);

        return new self(
            paymentId: (string) ($payment['PaymentId'] ?? ''),
            tid: (string) ($payment['Tid'] ?? ''),
            status: PaymentStatus::fromCode($statusCode),
            amount: (int) ($payment['Amount'] ?? 0),
            merchantOrderId: (string) ($body['MerchantOrderId'] ?? $payment['MerchantOrderId'] ?? ''),
            proofOfSale: self::nullableString($payment['ProofOfSale'] ?? null),
            authorizationCode: self::nullableString($payment['AuthorizationCode'] ?? null),
            returnCode: self::nullableString($payment['ReturnCode'] ?? $payment['ProviderReturnCode'] ?? null),
            returnMessage: self::nullableString($payment['ReturnMessage'] ?? $payment['ProviderReturnMessage'] ?? null),
            sentOrderId: self::nullableString($payment['SentOrderId'] ?? $body['SentOrderId'] ?? null),
            capturedAmount: isset($payment['CapturedAmount']) ? (int) $payment['CapturedAmount'] : null,
            installments: isset($payment['Installments']) ? (int) $payment['Installments'] : null,
            cardToken: self::nullableString($creditCard['CardToken'] ?? $payment['CardToken'] ?? null),
            currency: self::nullableString($payment['Currency'] ?? null),
            gatewayResponse: $body
        );
    }

    public function isAuthorized(): bool
    {
        return $this->status->isApproved();
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = (string) $value;

        return $string === '' ? null : $string;
    }
}
