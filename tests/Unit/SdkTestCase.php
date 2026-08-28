<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Cielo;
use CieloSdk\Environment;
use CieloSdk\Store;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use PHPUnit\Framework\TestCase;

abstract class SdkTestCase extends TestCase
{
    /**
     * @var list<array<string, mixed>>
     */
    protected array $history = [];

    protected function sdk(MockHandler $mock): Cielo
    {
        $this->history = [];
        $handlerStack = HandlerStack::create($mock);
        $handlerStack->push(Middleware::history($this->history));

        return new Cielo(
            new Store(
                '8937bd5b-9796-494d-9fe5-f76b3e4da633',
                'XKGHUBSBKIRXKAVPSKWLVXYCLVJUGTNZLIHPUSYV',
                Environment::sandbox()
            ),
            new Client(['handler' => $handlerStack])
        );
    }

    protected function lastRequestUri(): string
    {
        return $this->requestUriAt(0);
    }

    protected function requestUriAt(int $index): string
    {
        $request = $this->history[$index]['request'] ?? null;
        $this->assertNotNull($request);

        return (string) $request->getUri();
    }

    protected function lastRequestMethod(): string
    {
        return $this->requestMethodAt(0);
    }

    protected function requestMethodAt(int $index): string
    {
        $request = $this->history[$index]['request'] ?? null;
        $this->assertNotNull($request);

        return $request->getMethod();
    }

    /**
     * @return array<string, mixed>
     */
    protected function lastRequestJson(): array
    {
        $request = $this->history[0]['request'] ?? null;
        $this->assertNotNull($request);
        $decoded = json_decode((string) $request->getBody(), true);
        $this->assertIsArray($decoded);

        return $decoded;
    }
}
