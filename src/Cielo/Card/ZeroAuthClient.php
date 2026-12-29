<?php

declare(strict_types=1);

namespace CieloSdk\Card;

use CieloSdk\CieloBaseClient;
use CieloSdk\CreditCard\CreditCard;
use DomainException;

final class ZeroAuthClient extends CieloBaseClient
{
    public function validate(
        #[\SensitiveParameter]
        CreditCard $card,
        string $cardType = 'CreditCard'
    ): ZeroAuthResponse {
        $payload = [
            'CardType' => $cardType,
            'Holder' => $card->holder,
            'ExpirationDate' => $card->expirationDate,
            'Brand' => $card->brand,
        ];

        if ($card->cardToken !== null && $card->cardToken !== '') {
            $payload['CardToken'] = $card->cardToken;
        }

        if ($card->number !== null && $card->number !== '') {
            $payload['CardNumber'] = preg_replace('/\D/', '', $card->number) ?? $card->number;
        } elseif (!isset($payload['CardToken'])) {
            throw new DomainException('card number or cardToken is required');
        }

        if ($card->securityCode !== null && $card->securityCode !== '') {
            $payload['SecurityCode'] = $card->securityCode;
        }

        $body = $this->requestTransactional('POST', '/1/zeroauth/', [
            'json' => $payload,
        ]);

        return ZeroAuthResponse::fromApi($body);
    }
}
