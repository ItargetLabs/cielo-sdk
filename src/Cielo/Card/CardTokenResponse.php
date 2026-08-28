<?php

declare(strict_types=1);

namespace CieloSdk\Card;

final class CardTokenResponse
{
    /**
     * @param array<string, mixed> $gatewayResponse
     */
    public function __construct(
        public readonly string $cardToken,
        public readonly array $gatewayResponse = []
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromApi(array $body): self
    {
        return new self(
            cardToken: (string) ($body['CardToken'] ?? $body['Cardtoken'] ?? ''),
            gatewayResponse: $body
        );
    }
}
