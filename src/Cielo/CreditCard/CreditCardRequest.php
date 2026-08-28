<?php

declare(strict_types=1);

namespace CieloSdk\CreditCard;

use CieloSdk\Customer;
use DomainException;

final class CreditCardRequest
{
    /**
     * @param array<string, mixed> $extraPayment Campos extras mesclados no nó Payment
     */
    public function __construct(
        public string $merchantOrderId,
        public int $amount,
        public Customer $customer,
        public ?CreditCard $creditCard = null,
        public ?string $cardToken = null,
        public int $installments = 1,
        public bool $capture = true,
        public string $currency = 'BRL',
        public string $country = 'BRA',
        public ?string $softDescriptor = null,
        public bool $authenticate = false,
        public bool $saveCard = false,
        public ?string $interest = null,
        public ?int $serviceTaxAmount = null,
        public array $extraPayment = []
    ) {
        if ($this->merchantOrderId === '') {
            throw new DomainException('merchantOrderId is required');
        }

        if ($this->amount <= 0) {
            throw new DomainException('amount must be greater than zero (value in cents)');
        }

        if ($this->installments < 1) {
            throw new DomainException('installments must be at least 1');
        }

        if ($this->creditCard === null && ($this->cardToken === null || $this->cardToken === '')) {
            throw new DomainException('creditCard or cardToken is required');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $creditCard = $this->buildCreditCardPayload();

        $payment = [
            'Type' => 'CreditCard',
            'Amount' => $this->amount,
            'Installments' => $this->installments,
            'Capture' => $this->capture,
            'Authenticate' => $this->authenticate,
            'Currency' => $this->currency,
            'Country' => $this->country,
            'CreditCard' => $creditCard,
        ];

        if ($this->softDescriptor !== null && $this->softDescriptor !== '') {
            $payment['SoftDescriptor'] = $this->softDescriptor;
        }

        if ($this->interest !== null && $this->interest !== '') {
            $payment['Interest'] = $this->interest;
        }

        if ($this->serviceTaxAmount !== null) {
            $payment['ServiceTaxAmount'] = $this->serviceTaxAmount;
        }

        if ($this->extraPayment !== []) {
            $payment = array_merge($payment, $this->extraPayment);
        }

        return [
            'MerchantOrderId' => $this->merchantOrderId,
            'Customer' => $this->customer->toArray(),
            'Payment' => $payment,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCreditCardPayload(): array
    {
        if ($this->creditCard !== null) {
            $payload = $this->creditCard->toArray();
            if ($this->saveCard) {
                $payload['SaveCard'] = true;
            }

            if ($this->cardToken !== null && $this->cardToken !== '' && !isset($payload['CardToken'])) {
                $payload['CardToken'] = $this->cardToken;
            }

            return $payload;
        }

        return [
            'CardToken' => (string) $this->cardToken,
            'SaveCard' => $this->saveCard,
        ];
    }
}
