<?php

declare(strict_types=1);

namespace CieloSdk\Query;

use CieloSdk\CieloBaseClient;
use DomainException;

final class QueryClient extends CieloBaseClient
{
    public function getByPaymentId(string $paymentId): SaleResponse
    {
        $this->assertNotEmpty($paymentId, 'paymentId');

        $body = $this->requestQuery('GET', '/1/sales/' . rawurlencode($paymentId));

        return SaleResponse::fromApi($body);
    }

    public function getByTid(string $tid): SaleResponse
    {
        $this->assertNotEmpty($tid, 'tid');

        $body = $this->requestQuery('GET', '/1/sales/acquirerTid/' . rawurlencode($tid));

        return SaleResponse::fromApi($body);
    }

    public function getByMerchantOrderId(string $merchantOrderId): MerchantOrderQueryResponse
    {
        $this->assertNotEmpty($merchantOrderId, 'merchantOrderId');

        $body = $this->requestQuery('GET', '/1/sales', [
            'query' => [
                'merchantOrderId' => $merchantOrderId,
            ],
        ]);

        return MerchantOrderQueryResponse::fromApi($body);
    }

    private function assertNotEmpty(string $value, string $field): void
    {
        if ($value === '') {
            throw new DomainException($field . ' is required');
        }
    }
}
