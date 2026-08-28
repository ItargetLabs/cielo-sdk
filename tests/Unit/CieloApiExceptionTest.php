<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\CreditCard\CreditCard;
use CieloSdk\Exception\CieloApiException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class CieloApiExceptionTest extends SdkTestCase
{
    public function testHttp400ReturnsCieloApiExceptionWithCodeAndMessage(): void
    {
        $mock = new MockHandler([
            new Response(400, [], json_encode([
                [
                    'Code' => 122,
                    'Message' => 'MerchantOrderId is required',
                ],
            ], JSON_THROW_ON_ERROR)),
        ]);

        try {
            $this->sdk($mock)->getSale('24bc8366-fc31-4d6c-8555-17049dd17125');
            $this->fail('Expected CieloApiException');
        } catch (CieloApiException $exception) {
            $this->assertSame(400, $exception->getCode());
            $this->assertSame('122: MerchantOrderId is required', $exception->getMessage());
            $this->assertCount(1, $exception->getErrors());
            $this->assertSame(122, $exception->getErrors()[0]['Code']);
        }
    }

    public function testObjectErrorPayloadIsNormalized(): void
    {
        $mock = new MockHandler([
            new Response(400, [], json_encode([
                'Code' => 57,
                'Message' => 'Bandeira inválida',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $this->expectException(CieloApiException::class);
        $this->expectExceptionMessage('57: Bandeira inválida');

        $this->sdk($mock)->zeroAuth(new CreditCard(
            holder: 'Cliente',
            expirationDate: '12/2030',
            brand: 'Unknown',
            number: '4111111111111111',
            securityCode: '123'
        ));
    }
}
