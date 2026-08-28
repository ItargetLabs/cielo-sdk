<?php

declare(strict_types=1);

namespace CieloSdk;

final class Store
{
    public function __construct(
        private readonly string $merchantId,
        private readonly string $merchantKey,
        private readonly Environment $environment,
        private ?string $requestId = null
    ) {
    }

    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    public function getMerchantKey(): string
    {
        return $this->merchantKey;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function setRequestId(?string $requestId): void
    {
        $this->requestId = $requestId;
    }
}
