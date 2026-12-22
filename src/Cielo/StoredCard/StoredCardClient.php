<?php

declare(strict_types=1);

namespace CieloSdk\StoredCard;

use CieloSdk\Card\CardTokenClient;
use CieloSdk\CreditCard\CreditCard;
use CieloSdk\CreditCard\CreditCardClient;
use CieloSdk\CreditCard\CreditCardResponse;
use CieloSdk\Exception\CieloApiException;
use CieloSdk\Exception\UnknownChargeResultException;
use CieloSdk\Query\MerchantOrderPayment;
use CieloSdk\Query\QueryClient;
use DomainException;

final class StoredCardClient
{
    public function __construct(
        private readonly CardTokenClient $cardTokenClient,
        private readonly CreditCardClient $creditCardClient,
        private readonly QueryClient $queryClient
    ) {
    }

    public function storeCard(CreditCard $card, string $customerName): StoredCard
    {
        $token = $this->cardTokenClient->create($card, $customerName)->cardToken;
        if ($token === '') {
            throw new DomainException('A Cielo não devolveu o token do cartão');
        }

        return new StoredCard(
            cardToken: $token,
            brand: $card->brand,
            lastFourDigits: substr((string) $card->number, -4),
            holderName: $card->holder,
            expirationDate: $card->expirationDate
        );
    }

    /**
     * @throws CieloApiException a Cielo não aceitou a requisição e nada foi cobrado
     * @throws UnknownChargeResultException não dá para saber se cobrou; consulte com findChargeByReference
     */
    public function chargeStoredCard(StoredCardChargeRequest $request): StoredCardCharge
    {
        try {
            $response = $this->creditCardClient->createStoredCardPayment($request);
        } catch (CieloApiException $e) {
            throw $e->wasRefusedByApi()
                ? $e
                : new UnknownChargeResultException($request->reference, $e->getMessage());
        }

        return $this->toCharge($request->reference, $response);
    }

    /**
     * Devolve null só quando a Cielo confirma que não há cobrança com a referência.
     *
     * @throws UnknownChargeResultException a consulta não foi conclusiva
     */
    public function findChargeByReference(string $reference): ?StoredCardCharge
    {
        $payments = $this->findPayments($reference);
        if (count($payments) > 1) {
            throw new UnknownChargeResultException($reference, 'há mais de uma cobrança com a mesma referência');
        }
        if ($payments === []) {
            return null;
        }
        try {
            $sale = $this->queryClient->getByPaymentId($payments[0]->paymentId);
        } catch (CieloApiException $e) {
            throw new UnknownChargeResultException($reference, $e->getMessage());
        }

        return $this->toCharge($reference, $sale->payment);
    }

    /**
     * @return list<MerchantOrderPayment>
     */
    private function findPayments(string $reference): array
    {
        try {
            $result = $this->queryClient->getByMerchantOrderId($reference);
        } catch (CieloApiException $e) {
            if ($e->isNotFound()) {
                return [];
            }
            throw new UnknownChargeResultException($reference, $e->getMessage());
        }
        $received = $result->gatewayResponse['Payments'] ?? null;
        if (!is_array($received)) {
            throw new UnknownChargeResultException($reference, 'a Cielo não devolveu a lista de cobranças');
        }
        if (count($received) !== count($result->payments)) {
            throw new UnknownChargeResultException($reference, 'a Cielo devolveu cobrança sem identificador');
        }

        return $result->payments;
    }

    private function toCharge(string $reference, CreditCardResponse $response): StoredCardCharge
    {
        if ($response->paymentId === '') {
            throw new UnknownChargeResultException($reference, 'a Cielo não devolveu os dados da cobrança');
        }

        return StoredCardCharge::fromResponse($response);
    }
}
