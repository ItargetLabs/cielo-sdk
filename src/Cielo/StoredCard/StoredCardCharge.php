<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

use CieloSdk\CreditCard\CreditCardResponse;

final class StoredCardCharge
{
    /**
     * @param string $reference nosso número da venda; confira com o que foi pedido, assim como o valor
     * @param int $amount valor em centavos
     */
    private function __construct(
        public readonly string $paymentId,
        public readonly string $reference,
        public readonly int $amount,
        public readonly string $tid,
        public readonly StoredCardChargeStatus $status,
        public readonly ?string $nsu,
        public readonly ?string $authorizationCode,
        public readonly ?string $responseCode,
        public readonly ?string $message,
        public readonly ?string $issuerTransactionId,
        public readonly ?string $transactionLinkId
    ) {
    }

    public static function fromResponse(CreditCardResponse $response): self
    {
        $payment = (array) ($response->gatewayResponse['Payment'] ?? []);

        return new self(
            paymentId: $response->paymentId,
            reference: $response->merchantOrderId,
            amount: $response->amount,
            tid: $response->tid,
            status: StoredCardChargeStatus::fromCielo($response->status),
            nsu: $response->proofOfSale,
            authorizationCode: $response->authorizationCode,
            responseCode: $response->returnCode,
            message: $response->returnMessage,
            issuerTransactionId: self::text($payment, 'IssuerTransactionId'),
            transactionLinkId: self::text($payment, 'TransactionLinkId')
        );
    }

    /**
     * @param array<string, mixed> $payment
     */
    private static function text(array $payment, string $name): ?string
    {
        $value = $payment[$name] ?? null;

        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }
}
