<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

use CieloSdk\Customer;
use DomainException;

final class StoredCardChargeRequest
{
    private const VALID_REFERENCE = '/^[A-Za-z0-9]{1,20}\z/';
    private const MASTERCARD = 'master';
    private const INITIATED_BY_CUSTOMER = 'C1';
    private const INITIATED_BY_STORE = 'M1';

    /**
     * @param string $reference nosso número da venda, único por tentativa: a Cielo não recusa número repetido
     * @param int $amount valor em centavos
     * @param string|null $securityCode só quando a pessoa acabou de digitar; nunca pode ser guardado
     * @param string $brand nome da bandeira na Cielo (Visa, Master, Elo...), em qualquer caixa
     * @param StoredCardRecurrence|null $recurrence nulo na compra avulsa
     */
    public function __construct(
        public readonly string $reference,
        public readonly int $amount,
        public readonly Customer $customer,
        public readonly string $cardToken,
        public readonly string $brand,
        public readonly int $installments = 1,
        public readonly ?string $securityCode = null,
        public readonly ?string $softDescriptor = null,
        public readonly ?StoredCardRecurrence $recurrence = null
    ) {
        if (preg_match(self::VALID_REFERENCE, $this->reference) !== 1) {
            throw new DomainException('A referência da cobrança aceita de 1 a 20 letras e números');
        }
        if ($this->amount <= 0) {
            throw new DomainException('O valor da cobrança precisa ser maior que zero');
        }
        if ($this->recurrence !== null && $this->installments > 1) {
            throw new DomainException('A cobrança recorrente não pode ser parcelada');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'MerchantOrderId' => $this->reference,
            'Customer' => $this->customer->toArray(),
            'Payment' => [
                'Type' => 'CreditCard',
                'Amount' => $this->amount,
                'Installments' => $this->installments,
                'Capture' => true,
                'CreditCard' => $this->creditCard(),
                ...array_filter([
                    'SoftDescriptor' => $this->softDescriptor,
                    'InitiatedTransactionIndicator' => $this->initiatedTransactionIndicator(),
                ]),
                ...$this->recurrence?->toArray() ?? [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function creditCard(): array
    {
        return array_filter([
            'CardToken' => $this->cardToken,
            'SecurityCode' => $this->securityCode,
            'Brand' => $this->brand,
            'CardOnFile' => [
                'Usage' => 'Used',
                'Reason' => $this->recurrence === null ? 'Unscheduled' : 'Recurring',
            ],
        ]);
    }

    /**
     * Exigido pela Mastercard. StandingOrder porque o valor pode mudar de um ciclo para o outro.
     *
     * @return array{Category: string, Subcategory: string}|null
     */
    private function initiatedTransactionIndicator(): ?array
    {
        if (strtolower($this->brand) !== self::MASTERCARD) {
            return null;
        }
        if ($this->recurrence === null) {
            return ['Category' => self::INITIATED_BY_CUSTOMER, 'Subcategory' => 'CredentialsOnFile'];
        }

        return [
            'Category' => $this->recurrence->isFirst() ? self::INITIATED_BY_CUSTOMER : self::INITIATED_BY_STORE,
            'Subcategory' => 'StandingOrder',
        ];
    }
}
