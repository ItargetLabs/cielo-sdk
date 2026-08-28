<?php

declare(strict_types=1);

namespace CieloSdk;

final class Customer
{
    public function __construct(
        public string $name,
        public ?string $email = null,
        public ?string $identity = null,
        public ?string $identityType = null,
        public ?string $birthdate = null,
        public ?Address $address = null,
        public ?Address $deliveryAddress = null,
        public ?Address $billing = null
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'Name' => $this->name,
        ];

        if ($this->email !== null && $this->email !== '') {
            $payload['Email'] = $this->email;
        }

        if ($this->identity !== null && $this->identity !== '') {
            $payload['Identity'] = preg_replace('/\D/', '', $this->identity) ?? $this->identity;
        }

        if ($this->identityType !== null && $this->identityType !== '') {
            $payload['IdentityType'] = $this->identityType;
        } elseif ($this->identity !== null && $this->identity !== '') {
            $digits = preg_replace('/\D/', '', $this->identity) ?? '';
            $payload['IdentityType'] = strlen($digits) > 11 ? 'CNPJ' : 'CPF';
        }

        if ($this->birthdate !== null && $this->birthdate !== '') {
            $payload['Birthdate'] = $this->birthdate;
        }

        if ($this->address !== null) {
            $address = $this->address->toArray();
            if ($address !== []) {
                $payload['Address'] = $address;
            }
        }

        if ($this->deliveryAddress !== null) {
            $delivery = $this->deliveryAddress->toArray();
            if ($delivery !== []) {
                $payload['DeliveryAddress'] = $delivery;
            }
        }

        if ($this->billing !== null) {
            $billing = $this->billing->toArray();
            if ($billing !== []) {
                $payload['Billing'] = $billing;
            }
        }

        return $payload;
    }
}
