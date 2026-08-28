<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\CreditCard\CreditCard;
use DomainException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class CardClientTest extends SdkTestCase
{
    public function testZeroAuthValidCard(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'Valid' => true,
                'ReturnCode' => '00',
                'ReturnMessage' => 'Transacao autorizada',
                'IssuerTransactionId' => '580027442382078',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->zeroAuth($this->card());

        $this->assertSame('POST', $this->lastRequestMethod());
        $this->assertStringContainsString('/1/zeroauth/', $this->lastRequestUri());
        $payload = $this->lastRequestJson();
        $this->assertSame('CreditCard', $payload['CardType']);
        $this->assertSame('4111111111111111', $payload['CardNumber']);
        $this->assertTrue($response->valid);
        $this->assertSame('00', $response->returnCode);
        $this->assertSame('580027442382078', $response->issuerTransactionId);
    }

    public function testZeroAuthInvalidCard(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'Valid' => false,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Autorizacao negada',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->zeroAuth($this->card());

        $this->assertFalse($response->valid);
        $this->assertSame('57', $response->returnCode);
    }

    public function testCreateCardToken(): void
    {
        $mock = new MockHandler([
            new Response(201, [], json_encode([
                'CardToken' => 'db62dc71-d07b-4745-9969-42697b988ccb',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->createCardToken($this->card(), 'Comprador Teste Cielo');

        $this->assertSame('POST', $this->lastRequestMethod());
        $this->assertStringContainsString('/1/card/', $this->lastRequestUri());
        $payload = $this->lastRequestJson();
        $this->assertSame('Comprador Teste Cielo', $payload['CustomerName']);
        $this->assertSame('4111111111111111', $payload['CardNumber']);
        $this->assertSame('Visa', $payload['Brand']);
        $this->assertSame('db62dc71-d07b-4745-9969-42697b988ccb', $response->cardToken);
    }

    public function testCreateCardTokenRequiresNumber(): void
    {
        $this->expectException(DomainException::class);

        $card = new CreditCard(
            holder: 'Cliente Teste',
            expirationDate: '12/2030',
            brand: 'Visa',
            cardToken: 'already-tokenized'
        );

        $this->sdk(new MockHandler())->createCardToken($card);
    }

    private function card(): CreditCard
    {
        return new CreditCard(
            holder: 'Cliente Teste',
            expirationDate: '12/2030',
            brand: 'Visa',
            number: '4111 1111 1111 1111',
            securityCode: '123'
        );
    }
}
