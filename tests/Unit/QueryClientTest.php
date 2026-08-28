<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\PaymentStatus;
use DomainException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class QueryClientTest extends SdkTestCase
{
    public function testGetSaleByPaymentId(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->salePayload(), JSON_THROW_ON_ERROR)),
        ]);

        $sale = $this->sdk($mock)->getSale('24bc8366-fc31-4d6c-8555-17049dd17125');

        $this->assertSame('GET', $this->lastRequestMethod());
        $this->assertStringContainsString('apiquerysandbox.cieloecommerce.cielo.com.br', $this->lastRequestUri());
        $this->assertStringContainsString('/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125', $this->lastRequestUri());
        $this->assertSame('2017051001', $sale->merchantOrderId);
        $this->assertSame('24bc8366-fc31-4d6c-8555-17049dd17125', $sale->getPaymentId());
        $this->assertSame('0711010318594', $sale->getTid());
        $this->assertSame(PaymentStatus::PaymentConfirmed, $sale->getStatus());
        $this->assertSame('Cliente Teste', $sale->customer['Name']);
    }

    public function testGetSaleByTid(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->salePayload(), JSON_THROW_ON_ERROR)),
        ]);

        $sale = $this->sdk($mock)->getSaleByTid('0711010318594');

        $this->assertStringContainsString('/1/sales/acquirerTid/0711010318594', $this->lastRequestUri());
        $this->assertSame('24bc8366-fc31-4d6c-8555-17049dd17125', $sale->getPaymentId());
    }

    public function testGetSalesByMerchantOrderId(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'ReasonCode' => 0,
                'ReasonMessage' => 'Successful',
                'Payments' => [
                    [
                        'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
                        'ReceveidDate' => '2017-05-10',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $result = $this->sdk($mock)->getSalesByMerchantOrderId('2017051001');

        $this->assertStringContainsString('/1/sales', $this->lastRequestUri());
        $this->assertStringContainsString('merchantOrderId=2017051001', $this->lastRequestUri());
        $this->assertSame(0, $result->reasonCode);
        $this->assertCount(1, $result->payments);
        $this->assertSame('24bc8366-fc31-4d6c-8555-17049dd17125', $result->payments[0]->paymentId);
        $this->assertSame('2017-05-10', $result->payments[0]->receivedDate);
    }

    public function testCheckPaymentStatus(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->salePayload(), JSON_THROW_ON_ERROR)),
        ]);

        $status = $this->sdk($mock)->checkPaymentStatus('24bc8366-fc31-4d6c-8555-17049dd17125');

        $this->assertSame(PaymentStatus::PaymentConfirmed, $status);
    }

    public function testGetSaleRequiresPaymentId(): void
    {
        $this->expectException(DomainException::class);
        $this->sdk(new MockHandler())->getSale('');
    }

    /**
     * @return array<string, mixed>
     */
    private function salePayload(): array
    {
        return [
            'MerchantOrderId' => '2017051001',
            'Customer' => [
                'Name' => 'Cliente Teste',
                'Email' => 'cliente@test.com',
            ],
            'Payment' => [
                'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
                'Tid' => '0711010318594',
                'Status' => 2,
                'Amount' => 15700,
                'ProofOfSale' => '674532',
                'AuthorizationCode' => '123456',
                'ReturnCode' => '6',
                'ReturnMessage' => 'Operation Successful',
                'Type' => 'CreditCard',
            ],
        ];
    }
}
