<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\PaymentStatus;
use DomainException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class CaptureVoidTest extends SdkTestCase
{
    public function testCaptureTotal(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(2), JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->capture('24bc8366-fc31-4d6c-8555-17049dd17125');

        $this->assertSame('PUT', $this->lastRequestMethod());
        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/capture',
            $this->lastRequestUri()
        );
        $this->assertStringNotContainsString('amount=', $this->lastRequestUri());
        $this->assertSame(PaymentStatus::PaymentConfirmed, $response->status);
        $this->assertSame('0719094510712', $response->tid);
        $this->assertSame('6', $response->returnCode);
    }

    public function testCapturePartial(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(2), JSON_THROW_ON_ERROR)),
        ]);

        $this->sdk($mock)->capture('24bc8366-fc31-4d6c-8555-17049dd17125', 5000);

        $this->assertStringContainsString('amount=5000', $this->lastRequestUri());
    }

    public function testVoidByPaymentIdTotal(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(10), JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->void('24bc8366-fc31-4d6c-8555-17049dd17125');

        $this->assertSame('PUT', $this->lastRequestMethod());
        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/void',
            $this->lastRequestUri()
        );
        $this->assertStringNotContainsString('amount=', $this->lastRequestUri());
        $this->assertSame(PaymentStatus::Voided, $response->status);
    }

    public function testVoidPartialWithReason(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->void(
            '24bc8366-fc31-4d6c-8555-17049dd17125',
            3000,
            'HighRisk'
        );

        $this->assertStringContainsString('amount=3000', $this->lastRequestUri());
        $this->assertSame(['Reason' => 'HighRisk'], $this->lastRequestJson());
        $this->assertSame(PaymentStatus::Refunded, $response->status);
    }

    public function testVoidByMerchantOrderId(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(10), JSON_THROW_ON_ERROR)),
        ]);

        $this->sdk($mock)->voidByMerchantOrderId('2017051001', 15700);

        $this->assertStringContainsString('/1/sales/OrderId/2017051001/void', $this->lastRequestUri());
        $this->assertStringContainsString('amount=15700', $this->lastRequestUri());
    }

    public function testRefundIsAliasOfVoid(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->refund('24bc8366-fc31-4d6c-8555-17049dd17125', 15700);

        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/void',
            $this->lastRequestUri()
        );
        $this->assertStringContainsString('amount=15700', $this->lastRequestUri());
        $this->assertSame(PaymentStatus::Refunded, $response->status);
    }

    public function testRefundByMerchantOrderId(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $this->sdk($mock)->refundByMerchantOrderId('2017051001');

        $this->assertStringContainsString('/1/sales/OrderId/2017051001/void', $this->lastRequestUri());
    }

    public function testRefundByAcquirerTidResolvesPaymentId(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->saleByTidPayload(), JSON_THROW_ON_ERROR)),
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $response = $this->sdk($mock)->refund(
            acquirerTid: '0711010318594',
            amount: 15700
        );

        $this->assertSame('GET', $this->requestMethodAt(0));
        $this->assertStringContainsString(
            '/1/sales/acquirerTid/0711010318594',
            $this->requestUriAt(0)
        );
        $this->assertSame('PUT', $this->requestMethodAt(1));
        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/void',
            $this->requestUriAt(1)
        );
        $this->assertStringContainsString('amount=15700', $this->requestUriAt(1));
        $this->assertSame(PaymentStatus::Refunded, $response->status);
    }

    public function testRefundByTid(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->saleByTidPayload(), JSON_THROW_ON_ERROR)),
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $this->sdk($mock)->refundByTid('0711010318594');

        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/void',
            $this->requestUriAt(1)
        );
    }

    public function testRefundPrefersPaymentIdOverTid(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->operationPayload(11), JSON_THROW_ON_ERROR)),
        ]);

        $this->sdk($mock)->refund(
            '24bc8366-fc31-4d6c-8555-17049dd17125',
            acquirerTid: '0711010318594'
        );

        $this->assertCount(1, $this->history);
        $this->assertStringContainsString(
            '/1/sales/24bc8366-fc31-4d6c-8555-17049dd17125/void',
            $this->lastRequestUri()
        );
    }

    public function testRefundRequiresPaymentIdOrTid(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('paymentId or acquirerTid is required');
        $this->sdk(new MockHandler())->refund();
    }

    /**
     * @return array<string, mixed>
     */
    private function saleByTidPayload(): array
    {
        return [
            'MerchantOrderId' => '2017051001',
            'Payment' => [
                'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
                'Tid' => '0711010318594',
                'Status' => 2,
                'Amount' => 15700,
            ],
        ];
    }

    public function testCaptureRequiresPaymentId(): void
    {
        $this->expectException(DomainException::class);
        $this->sdk(new MockHandler())->capture('');
    }

    /**
     * @return array<string, mixed>
     */
    private function operationPayload(int $status): array
    {
        return [
            'Status' => $status,
            'Tid' => '0719094510712',
            'ProofOfSale' => '4510712',
            'AuthorizationCode' => '693066',
            'ReturnCode' => $status === 10 || $status === 11 ? '9' : '6',
            'ReturnMessage' => 'Operation Successful',
        ];
    }
}
