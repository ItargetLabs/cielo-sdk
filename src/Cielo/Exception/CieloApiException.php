<?php

declare(strict_types=1);

namespace CieloSdk\Exception;

use RuntimeException;
use Throwable;

final class CieloApiException extends RuntimeException
{
    /**
     * @param array<int, array<string, mixed>> $errors
     * @param array<string, mixed>|list<mixed>|null $body
     */
    public function __construct(
        string $message,
        int $code = 0,
        private readonly array $errors = [],
        private readonly mixed $body = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * A Cielo respondeu que não aceitou a requisição, então nada foi processado.
     */
    public function wasRefusedByApi(): bool
    {
        return $this->getCode() >= 400 && $this->getCode() < 500;
    }

    public function isNotFound(): bool
    {
        return $this->getCode() === 404;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>|list<mixed>|null
     */
    public function getBody(): mixed
    {
        return $this->body;
    }
}
