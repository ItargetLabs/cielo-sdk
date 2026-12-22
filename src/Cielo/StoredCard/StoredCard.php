<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

/**
 * Cartão guardado no cofre da Cielo: o token para cobrar e o que pode aparecer na tela.
 */
final class StoredCard
{
    public function __construct(
        public readonly string $cardToken,
        public readonly string $brand,
        public readonly string $lastFourDigits,
        public readonly string $holderName,
        public readonly string $expirationDate
    ) {
    }
}
