<?php

declare(strict_types=1);

namespace CieloSdk\Exception;

use RuntimeException;
use Throwable;

final class CieloApiException extends RuntimeException
{
    /** Códigos que a Cielo documenta como requisição não processada. Fora da lista, o resultado é desconhecido. */
    private const REFUSED = [400, 401, 403, 404, 405];

    private const DUPLICATED_REFERENCE = '302';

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
        return in_array($this->getCode(), self::REFUSED, true);
    }

    /**
     * O MerchantOrderId já foi usado: pode existir uma cobrança com ele, então isto não é uma recusa.
     */
    public function hasDuplicatedReference(): bool
    {
        return in_array(self::DUPLICATED_REFERENCE, array_map('strval', array_column($this->errors, 'Code')), true);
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
