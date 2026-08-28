<?php

declare(strict_types=1);

namespace CieloSdk;

final class Address
{
    public function __construct(
        public ?string $street = null,
        public ?string $number = null,
        public ?string $complement = null,
        public ?string $zipCode = null,
        public ?string $neighborhood = null,
        public ?string $city = null,
        public ?string $state = null,
        public ?string $country = 'BRA'
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        $payload = [];

        if ($this->street !== null && $this->street !== '') {
            $payload['Street'] = $this->street;
        }

        if ($this->number !== null && $this->number !== '') {
            $payload['Number'] = $this->number;
        }

        if ($this->complement !== null && $this->complement !== '') {
            $payload['Complement'] = $this->complement;
        }

        if ($this->zipCode !== null && $this->zipCode !== '') {
            $payload['ZipCode'] = preg_replace('/\D/', '', $this->zipCode) ?? $this->zipCode;
        }

        if ($this->neighborhood !== null && $this->neighborhood !== '') {
            $payload['Neighborhood'] = $this->neighborhood;
        }

        if ($this->city !== null && $this->city !== '') {
            $payload['City'] = $this->city;
        }

        if ($this->state !== null && $this->state !== '') {
            $payload['State'] = $this->state;
        }

        if ($this->country !== null && $this->country !== '') {
            $payload['Country'] = $this->country;
        }

        return $payload;
    }
}
