<?php

declare(strict_types=1);

namespace CieloSdk;

use CieloSdk\Capture\CaptureResponse;
use CieloSdk\Card\CardTokenClient;
use CieloSdk\Card\CardTokenResponse;
use CieloSdk\Card\ZeroAuthClient;
use CieloSdk\Card\ZeroAuthResponse;
use CieloSdk\CreditCard\CreditCard;
use CieloSdk\CreditCard\CreditCardClient;
use CieloSdk\CreditCard\CreditCardRequest;
use CieloSdk\CreditCard\CreditCardResponse;
use CieloSdk\Notification\NotificationParser;
use CieloSdk\Query\MerchantOrderQueryResponse;
use CieloSdk\Query\QueryClient;
use CieloSdk\Query\SaleResponse;
use CieloSdk\StoredCard\StoredCard;
use CieloSdk\StoredCard\StoredCardCharge;
use CieloSdk\StoredCard\StoredCardChargeRequest;
use CieloSdk\StoredCard\StoredCardClient;
use CieloSdk\Void\VoidResponse;
use DomainException;
use GuzzleHttp\Client;

final class Cielo
{
    public function __construct(
        private readonly Store $store,
        private ?Client $httpClient = null
    ) {
    }

    public function createCreditCardPayment(
        #[\SensitiveParameter]
        CreditCardRequest $request
    ): CreditCardResponse {
        return $this->creditCardClient()->createPayment($request);
    }

    public function capture(
        string $paymentId,
        ?int $amount = null,
        ?int $serviceTaxAmount = null
    ): CaptureResponse {
        return $this->creditCardClient()->capture($paymentId, $amount, $serviceTaxAmount);
    }

    /**
     * Cancela ou estorna um pagamento pelo PaymentId ou pelo Tid da adquirente.
     * A API Cielo só aceita void por PaymentId; se vier apenas o acquirerTid,
     * o SDK consulta a transação e resolve o PaymentId.
     */
    public function void(
        ?string $paymentId = null,
        ?int $amount = null,
        ?string $reason = null,
        ?string $acquirerTid = null
    ): VoidResponse {
        return $this->creditCardClient()->void(
            $this->resolvePaymentId($paymentId, $acquirerTid),
            $amount,
            $reason
        );
    }

    /**
     * Alias de void(): estorno/cancelamento por PaymentId ou acquirerTid.
     */
    public function refund(
        ?string $paymentId = null,
        ?int $amount = null,
        ?string $reason = null,
        ?string $acquirerTid = null
    ): VoidResponse {
        return $this->void($paymentId, $amount, $reason, $acquirerTid);
    }

    public function voidByTid(string $acquirerTid, ?int $amount = null, ?string $reason = null): VoidResponse
    {
        return $this->void(acquirerTid: $acquirerTid, amount: $amount, reason: $reason);
    }

    public function refundByTid(string $acquirerTid, ?int $amount = null, ?string $reason = null): VoidResponse
    {
        return $this->voidByTid($acquirerTid, $amount, $reason);
    }

    public function voidByMerchantOrderId(
        string $merchantOrderId,
        ?int $amount = null,
        ?string $reason = null
    ): VoidResponse {
        return $this->creditCardClient()->voidByMerchantOrderId($merchantOrderId, $amount, $reason);
    }

    /**
     * Alias de voidByMerchantOrderId(): estorno/cancelamento pelo MerchantOrderId.
     */
    public function refundByMerchantOrderId(
        string $merchantOrderId,
        ?int $amount = null,
        ?string $reason = null
    ): VoidResponse {
        return $this->voidByMerchantOrderId($merchantOrderId, $amount, $reason);
    }

    public function getSale(string $paymentId): SaleResponse
    {
        return $this->queryClient()->getByPaymentId($paymentId);
    }

    public function getSaleByTid(string $tid): SaleResponse
    {
        return $this->queryClient()->getByTid($tid);
    }

    public function getSalesByMerchantOrderId(string $merchantOrderId): MerchantOrderQueryResponse
    {
        return $this->queryClient()->getByMerchantOrderId($merchantOrderId);
    }

    public function checkPaymentStatus(string $paymentId): PaymentStatus
    {
        return $this->getSale($paymentId)->getStatus();
    }

    public function zeroAuth(
        #[\SensitiveParameter]
        CreditCard $card,
        string $cardType = 'CreditCard'
    ): ZeroAuthResponse {
        return $this->zeroAuthClient()->validate($card, $cardType);
    }

    public function createCardToken(
        #[\SensitiveParameter]
        CreditCard $card,
        ?string $customerName = null
    ): CardTokenResponse {
        return $this->cardTokenClient()->create($card, $customerName);
    }

    public function storeCard(#[\SensitiveParameter] CreditCard $card, string $customerName): StoredCard
    {
        return $this->storedCardClient()->storeCard($card, $customerName);
    }

    public function chargeStoredCard(#[\SensitiveParameter] StoredCardChargeRequest $request): StoredCardCharge
    {
        return $this->storedCardClient()->chargeStoredCard($request);
    }

    public function findChargeByReference(string $reference): ?StoredCardCharge
    {
        return $this->storedCardClient()->findChargeByReference($reference);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{
     *     paymentId: string,
     *     recurrentPaymentId: string|null,
     *     changeType: int,
     *     changeTypeDescription: string,
     *     rawPayload: array<string, mixed>
     * }
     */
    public static function parseNotification(array $payload): array
    {
        return NotificationParser::parse($payload);
    }

    private function resolvePaymentId(?string $paymentId, ?string $acquirerTid): string
    {
        if ($paymentId !== null && $paymentId !== '') {
            return $paymentId;
        }

        if ($acquirerTid === null || $acquirerTid === '') {
            throw new DomainException('paymentId or acquirerTid is required');
        }

        $resolved = $this->queryClient()->getByTid($acquirerTid)->getPaymentId();
        if ($resolved === '') {
            throw new DomainException('could not resolve PaymentId from acquirerTid');
        }

        return $resolved;
    }

    private function creditCardClient(): CreditCardClient
    {
        return new CreditCardClient($this->store, $this->httpClient);
    }

    private function queryClient(): QueryClient
    {
        return new QueryClient($this->store, $this->httpClient);
    }

    private function zeroAuthClient(): ZeroAuthClient
    {
        return new ZeroAuthClient($this->store, $this->httpClient);
    }

    private function cardTokenClient(): CardTokenClient
    {
        return new CardTokenClient($this->store, $this->httpClient);
    }

    private function storedCardClient(): StoredCardClient
    {
        return new StoredCardClient($this->cardTokenClient(), $this->creditCardClient(), $this->queryClient());
    }
}
