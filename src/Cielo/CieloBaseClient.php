<?php

declare(strict_types=1);

namespace CieloSdk;

use CieloSdk\Exception\CieloApiException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;

class CieloBaseClient
{
    private Client $httpClient;

    public function __construct(
        private readonly Store $store,
        ?Client $httpClient = null
    ) {
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => 30,
            'verify' => true,
        ]);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    protected function requestTransactional(
        string $method,
        string $path,
        #[\SensitiveParameter]
        array $options = []
    ): array {
        return $this->request($method, $this->buildUrl($this->store->getEnvironment()->getApiUrl(), $path), $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    protected function requestQuery(string $method, string $path, array $options = []): array
    {
        return $this->request($method, $this->buildUrl($this->store->getEnvironment()->getQueryUrl(), $path), $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $url,
        #[\SensitiveParameter]
        array $options
    ): array {
        $headers = $this->defaultHeaders();
        $existing = $options['headers'] ?? [];
        if (is_array($existing)) {
            /** @var array<string, string> $existing */
            $headers = array_merge($headers, $existing);
        }
        $options['headers'] = $headers;

        try {
            $response = $this->httpClient->request($method, $url, $options);
            $decoded = json_decode((string) $response->getBody(), true);

            return is_array($decoded) ? $decoded : [];
        } catch (RequestException $exception) {
            throw $this->toApiException($exception);
        } catch (GuzzleException $exception) {
            throw new CieloApiException(
                $exception->getMessage(),
                (int) $exception->getCode(),
                [],
                null,
                $this->causeWithoutRequest($exception)
            );
        }
    }

    /**
     * A exceção original leva a requisição, com cartão, CVV e MerchantKey. O tipo é mantido porque quem usa o SDK
     * classifica o erro pela causa.
     */
    private function causeWithoutRequest(#[\SensitiveParameter] GuzzleException $exception): TransferException
    {
        return new TransferException($exception->getMessage(), (int) $exception->getCode());
    }

    /**
     * @return array<string, string>
     */
    private function defaultHeaders(): array
    {
        $headers = [
            'MerchantId' => $this->store->getMerchantId(),
            'MerchantKey' => $this->store->getMerchantKey(),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $requestId = $this->store->getRequestId();
        if ($requestId !== null && $requestId !== '') {
            $headers['RequestId'] = $requestId;
        }

        return $headers;
    }

    private function buildUrl(string $baseUrl, string $path): string
    {
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    private function toApiException(#[\SensitiveParameter] RequestException $exception): CieloApiException
    {
        $cause = $this->causeWithoutRequest($exception);
        $response = $exception->getResponse();
        if ($response === null) {
            return new CieloApiException($cause->getMessage(), $cause->getCode(), [], null, $cause);
        }

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();
        $decoded = json_decode($rawBody, true);
        $errors = $this->normalizeErrors($decoded);
        $message = $this->formatErrorMessage($errors, $exception->getMessage());

        /** @var array<string, mixed>|list<mixed>|null $body */
        $body = is_array($decoded) ? $decoded : null;

        return new CieloApiException($message, $statusCode, $errors, $body, $cause);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeErrors(mixed $decoded): array
    {
        if (!is_array($decoded)) {
            return [];
        }

        if ($decoded !== [] && array_is_list($decoded) && is_array($decoded[0] ?? null)) {
            $errors = [];
            foreach ($decoded as $item) {
                if (is_array($item)) {
                    $errors[] = $item;
                }
            }

            return $errors;
        }

        if (isset($decoded['Code']) || isset($decoded['Message']) || isset($decoded['ReturnCode'])) {
            return [$decoded];
        }

        return [];
    }

    /**
     * @param array<int, array<string, mixed>> $errors
     */
    private function formatErrorMessage(array $errors, string $fallback): string
    {
        if ($errors === []) {
            return $fallback;
        }

        $parts = [];
        foreach ($errors as $error) {
            $code = $error['Code'] ?? $error['ReturnCode'] ?? null;
            $message = $error['Message'] ?? $error['ReturnMessage'] ?? null;
            if ($code !== null && $message !== null) {
                $parts[] = sprintf('%s: %s', (string) $code, (string) $message);
                continue;
            }

            if (is_string($message) && $message !== '') {
                $parts[] = $message;
            }
        }

        return $parts !== [] ? implode(' | ', $parts) : $fallback;
    }
}
