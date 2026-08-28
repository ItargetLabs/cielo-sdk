<?php

declare(strict_types=1);

namespace CieloSdk;

final class Environment
{
    private function __construct(
        private readonly string $apiUrl,
        private readonly string $queryUrl
    ) {
    }

    public static function production(): self
    {
        return new self(
            'https://api.cieloecommerce.cielo.com.br/',
            'https://apiquery.cieloecommerce.cielo.com.br/'
        );
    }

    public static function sandbox(): self
    {
        return new self(
            'https://apisandbox.cieloecommerce.cielo.com.br/',
            'https://apiquerysandbox.cieloecommerce.cielo.com.br/'
        );
    }

    public static function fromString(string $environment): self
    {
        return strtolower(trim($environment)) === 'production'
            ? self::production()
            : self::sandbox();
    }

    public function getApiUrl(): string
    {
        return $this->apiUrl;
    }

    public function getQueryUrl(): string
    {
        return $this->queryUrl;
    }

    public function isSandbox(): bool
    {
        return str_contains($this->apiUrl, 'sandbox');
    }
}
