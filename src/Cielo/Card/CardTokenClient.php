<?php

declare(strict_types=1);

namespace CieloSdk\Card;

use CieloSdk\CieloBaseClient;
use CieloSdk\CreditCard\CreditCard;
use DomainException;

final class CardTokenClient extends CieloBaseClient
{
    public function create(#[\SensitiveParameter] CreditCard $card, ?string $customerName = null): CardTokenResponse
    {
        if ($card->number === null || $card->number === '') {
            throw new DomainException('card number is required to create a card token');
        }

        $payload = [
            'CustomerName' => $customerName ?? $card->holder,
            'CardNumber' => preg_replace('/\D/', '', $card->number) ?? $card->number,
            'Holder' => $card->holder,
            'ExpirationDate' => $card->expirationDate,
            'Brand' => $card->brand,
        ];

        $body = $this->requestTransactional('POST', '/1/card/', [
            'json' => $payload,
        ]);

        return CardTokenResponse::fromApi($body);
    }
}
