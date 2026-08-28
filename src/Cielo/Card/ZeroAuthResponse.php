<?php

declare(strict_types=1);

namespace CieloSdk\Card;

final class ZeroAuthResponse
{
    /**
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly bool $valid,
        public readonly ?string $returnCode = null,
        public readonly ?string $returnMessage = null,
        public readonly ?string $issuerTransactionId = null,
        public readonly ?string $transactionLinkId = null,
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        return new self(
            valid: (bool) ($body['Valid'] ?? false),
            returnCode: self::nullableString($body['ReturnCode'] ?? null),
            returnMessage: self::nullableString($body['ReturnMessage'] ?? null),
            issuerTransactionId: self::nullableString($body['IssuerTransactionId'] ?? null),
            transactionLinkId: self::nullableString($body['TransactionLinkId'] ?? null),
            gatewayResponse: $body
        );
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
