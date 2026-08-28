<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Address;
use CieloSdk\CreditCard\CreditCard;
use CieloSdk\CreditCard\CreditCardRequest;
use CieloSdk\Customer;
use CieloSdk\PaymentStatus;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class CreditCardClientTest extends SdkTestCase
{
    public function testCreateCreditCardPaymentWithAutomaticCapture(): void
    {
        $body = json_encode($this->salePayload(status: 2, capturedAmount: 15700), JSON_THROW_ON_ERROR);
        $mock = new MockHandler([
            new Response(201, [], $body),
        ]);

        $response = $this->sdk($mock)->createCreditCardPayment($this->request(capture: true));

        $this->assertSame('POST', $this->lastRequestMethod());
        $this->assertStringContainsString('/1/sales', $this->lastRequestUri());
        $this->assertStringContainsString('apisandbox.cieloecommerce.cielo.com.br', $this->lastRequestUri());

        $payload = $this->lastRequestJson();
        $this->assertSame('2017051001', $payload['MerchantOrderId']);
        $this->assertSame('CreditCard', $payload['Payment']['Type']);
        $this->assertSame(15700, $payload['Payment']['Amount']);
        $this->assertTrue($payload['Payment']['Capture']);
        $this->assertSame(1, $payload['Payment']['Installments']);
        $this->assertSame('4111111111111111', $payload['Payment']['CreditCard']['CardNumber']);
        $this->assertSame('12/2030', $payload['Payment']['CreditCard']['ExpirationDate']);

        $this->assertSame('24bc8366-fc31-4d6c-8555-17049dd17125', $response->paymentId);
        $this->assertSame('0711010318594', $response->tid);
        $this->assertSame(PaymentStatus::PaymentConfirmed, $response->status);
        $this->assertSame(15700, $response->amount);
        $this->assertSame(15700, $response->capturedAmount);
        $this->assertSame('674532', $response->proofOfSale);
        $this->assertSame('123456', $response->authorizationCode);
        $this->assertTrue($response->isAuthorized());
    }

    public function testCreateCreditCardPaymentWithLaterCapture(): void
    {
        $body = json_encode($this->salePayload(status: 1, capturedAmount: null), JSON_THROW_ON_ERROR);
        $mock = new MockHandler([
            new Response(201, [], $body),
        ]);

        $response = $this->sdk($mock)->createCreditCardPayment($this->request(capture: false, installments: 3));

        $payload = $this->lastRequestJson();
        $this->assertFalse($payload['Payment']['Capture']);
        $this->assertSame(3, $payload['Payment']['Installments']);
        $this->assertSame(PaymentStatus::Authorized, $response->status);
        $this->assertNull($response->capturedAmount);
        $this->assertTrue($response->isAuthorized());
    }

    public function testCreatePaymentWithCardToken(): void
    {
        $body = json_encode($this->salePayload(status: 2, capturedAmount: 15700), JSON_THROW_ON_ERROR);
        $mock = new MockHandler([
            new Response(201, [], $body),
        ]);

        $request = new CreditCardRequest(
            merchantOrderId: '2017051001',
            amount: 15700,
            customer: $this->customer(),
            creditCard: new CreditCard(
                holder: 'Cliente Teste',
                expirationDate: '12/2030',
                brand: 'Visa',
                securityCode: '123',
                cardToken: 'db62dc71-d07b-4745-9969-42697b988ccb'
            )
        );

        $this->sdk($mock)->createCreditCardPayment($request);

        $payload = $this->lastRequestJson();
        $this->assertSame('db62dc71-d07b-4745-9969-42697b988ccb', $payload['Payment']['CreditCard']['CardToken']);
        $this->assertArrayNotHasKey('CardNumber', $payload['Payment']['CreditCard']);
    }

    /**
     * @return array<string, mixed>
     */
    private function salePayload(int $status, ?int $capturedAmount): array
    {
        $payment = [
            'ServiceTaxAmount' => 0,
            'Installments' => 1,
            'Interest' => 0,
            'Capture' => $capturedAmount !== null,
            'Authenticate' => false,
            'Recurrent' => false,
            'CreditCard' => [
                'CardNumber' => '411111******1111',
                'Holder' => 'Cliente Teste',
                'ExpirationDate' => '12/2030',
                'SaveCard' => false,
                'Brand' => 'Visa',
            ],
            'ProofOfSale' => '674532',
            'Tid' => '0711010318594',
            'AuthorizationCode' => '123456',
            'PaymentId' => '24bc8366-fc31-4d6c-8555-17049dd17125',
            'Type' => 'CreditCard',
            'Amount' => 15700,
            'ReceivedDate' => '2017-05-11 13:07:00',
            'Currency' => 'BRL',
            'Country' => 'BRA',
            'Provider' => 'Simulado',
            'ReasonCode' => 0,
            'ReasonMessage' => 'Successful',
            'Status' => $status,
            'ReturnCode' => '6',
            'ReturnMessage' => 'Operation Successful',
        ];

        if ($capturedAmount !== null) {
            $payment['CapturedAmount'] = $capturedAmount;
        }

        return [
            'MerchantOrderId' => '2017051001',
            'Customer' => [
                'Name' => 'Cliente Teste',
                'Email' => 'cliente@test.com',
            ],
            'Payment' => $payment,
        ];
    }

    private function request(bool $capture, int $installments = 1): CreditCardRequest
    {
        return new CreditCardRequest(
            merchantOrderId: '2017051001',
            amount: 15700,
            customer: $this->customer(),
            creditCard: new CreditCard(
                holder: 'Cliente Teste',
                expirationDate: '12/2030',
                brand: 'Visa',
                number: '4111 1111 1111 1111',
                securityCode: '123'
            ),
            installments: $installments,
            capture: $capture,
            softDescriptor: 'LojaTeste'
        );
    }

    private function customer(): Customer
    {
        return new Customer(
            name: 'Cliente Teste',
            email: 'cliente@test.com',
            identity: '123.456.789-00',
            address: new Address(
                street: 'Rua A',
                number: '100',
                zipCode: '01234-567',
                neighborhood: 'Centro',
                city: 'Sao Paulo',
                state: 'SP'
            )
        );
    }
}
