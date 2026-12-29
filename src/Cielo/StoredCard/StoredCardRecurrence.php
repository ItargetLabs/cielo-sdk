<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

use DomainException;

/**
 * Posição da cobrança na recorrência: a primeira, feita pela própria pessoa, ou uma das seguintes, automáticas.
 */
final class StoredCardRecurrence
{
    private function __construct(
        private readonly ?string $issuerTransactionId,
        private readonly ?int $originalAmount,
        private readonly ?string $transactionLinkId
    ) {
    }

    /**
     * Compra em que a pessoa autoriza as próximas cobranças. A resposta traz os identificadores que `next` exige.
     */
    public static function first(): self
    {
        return new self(null, null, null);
    }

    /**
     * @param string $issuerTransactionId identificador devolvido na primeira compra
     * @param int $originalAmount valor da primeira compra, em centavos
     * @param string|null $transactionLinkId identificador da primeira compra, só na Mastercard
     */
    public static function next(
        string $issuerTransactionId,
        int $originalAmount,
        ?string $transactionLinkId = null
    ): self {
        if ($issuerTransactionId === '') {
            throw new DomainException('A cobrança recorrente precisa do identificador da primeira compra');
        }
        if ($originalAmount <= 0) {
            throw new DomainException('O valor da primeira compra precisa ser maior que zero');
        }

        return new self($issuerTransactionId, $originalAmount, $transactionLinkId);
    }

    public function isFirst(): bool
    {
        return $this->issuerTransactionId === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'Recurrent' => true,
            'IssuerTransactionId' => $this->issuerTransactionId,
            'OriginalRecurrentAmount' => $this->originalAmount,
            'TransactionLinkId' => $this->transactionLinkId,
        ]);
    }
}
