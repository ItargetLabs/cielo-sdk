<?php

declare(strict_types=1);

namespace CieloSdk\CreditCard;

final class CreditCard
{
    public function __construct(
        public string $holder,
        public string $expirationDate,
        public string $brand,
        public ?string $number = null,
        public ?string $securityCode = null,
        public bool $saveCard = false,
        public ?string $cardToken = null
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'Holder' => $this->holder,
            'ExpirationDate' => $this->expirationDate,
            'Brand' => $this->brand,
            'SaveCard' => $this->saveCard,
        ];

        if ($this->cardToken !== null && $this->cardToken !== '') {
            $payload['CardToken'] = $this->cardToken;
        }

        if ($this->number !== null && $this->number !== '') {
            $payload['CardNumber'] = preg_replace('/\D/', '', $this->number) ?? $this->number;
        }

        if ($this->securityCode !== null && $this->securityCode !== '') {
            $payload['SecurityCode'] = $this->securityCode;
        }

        return $payload;
    }
}
