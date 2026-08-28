<?php

declare(strict_types=1);

namespace CieloSdk\Capture;

use CieloSdk\PaymentStatus;

final class CaptureResponse
{
    /**
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly ?string $tid = null,
        public readonly ?string $proofOfSale = null,
        public readonly ?string $authorizationCode = null,
        public readonly ?string $returnCode = null,
        public readonly ?string $returnMessage = null,
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        return new self(
            status: PaymentStatus::fromCode((int) ($body['Status'] ?? 0)),
            tid: self::nullableString($body['Tid'] ?? null),
            proofOfSale: self::nullableString($body['ProofOfSale'] ?? null),
            authorizationCode: self::nullableString($body['AuthorizationCode'] ?? null),
            returnCode: self::nullableString($body['ReturnCode'] ?? null),
            returnMessage: self::nullableString($body['ReturnMessage'] ?? null),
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
