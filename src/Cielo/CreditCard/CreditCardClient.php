<?php

declare(strict_types=1);

namespace CieloSdk\CreditCard;

use CieloSdk\Capture\CaptureResponse;
use CieloSdk\CieloBaseClient;
use CieloSdk\StoredCard\StoredCardChargeRequest;
use CieloSdk\Void\VoidResponse;
use DomainException;

final class CreditCardClient extends CieloBaseClient
{
    public function createPayment(#[\SensitiveParameter] CreditCardRequest $request): CreditCardResponse
    {
        $body = $this->requestTransactional('POST', '/1/sales', [
            'json' => $request->toArray(),
        ]);

        return CreditCardResponse::fromApi($body);
    }

    public function createStoredCardPayment(
        #[\SensitiveParameter]
        StoredCardChargeRequest $request
    ): CreditCardResponse {
        $body = $this->requestTransactional('POST', '/1/sales', [
            'json' => $request->toArray(),
        ]);

        return CreditCardResponse::fromApi($body);
    }

    public function capture(string $paymentId, ?int $amount = null, ?int $serviceTaxAmount = null): CaptureResponse
    {
        $this->assertNotEmpty($paymentId, 'paymentId');

        $query = [];
        if ($amount !== null) {
            $query['amount'] = $amount;
        }
        if ($serviceTaxAmount !== null) {
            $query['serviceTaxAmount'] = $serviceTaxAmount;
        }

        $options = [];
        if ($query !== []) {
            $options['query'] = $query;
        }

        $body = $this->requestTransactional(
            'PUT',
            '/1/sales/' . rawurlencode($paymentId) . '/capture',
            $options
        );

        return CaptureResponse::fromApi($body);
    }

    public function void(string $paymentId, ?int $amount = null, ?string $reason = null): VoidResponse
    {
        $this->assertNotEmpty($paymentId, 'paymentId');

        return $this->sendVoid('/1/sales/' . rawurlencode($paymentId) . '/void', $amount, $reason);
    }

    public function refund(string $paymentId, ?int $amount = null, ?string $reason = null): VoidResponse
    {
        return $this->void($paymentId, $amount, $reason);
    }

    public function voidByMerchantOrderId(
        string $merchantOrderId,
        ?int $amount = null,
        ?string $reason = null
    ): VoidResponse {
        $this->assertNotEmpty($merchantOrderId, 'merchantOrderId');

        return $this->sendVoid(
            '/1/sales/OrderId/' . rawurlencode($merchantOrderId) . '/void',
            $amount,
            $reason
        );
    }

    public function refundByMerchantOrderId(
        string $merchantOrderId,
        ?int $amount = null,
        ?string $reason = null
    ): VoidResponse {
        return $this->voidByMerchantOrderId($merchantOrderId, $amount, $reason);
    }

    private function sendVoid(string $path, ?int $amount, ?string $reason): VoidResponse
    {
        $options = [];
        if ($amount !== null) {
            $options['query'] = ['amount' => $amount];
        }
        if ($reason !== null && $reason !== '') {
            $options['json'] = ['Reason' => $reason];
        }

        $body = $this->requestTransactional('PUT', $path, $options);

        return VoidResponse::fromApi($body);
    }

    private function assertNotEmpty(string $value, string $field): void
    {
        if ($value === '') {
            throw new DomainException($field . ' is required');
        }
    }
}
