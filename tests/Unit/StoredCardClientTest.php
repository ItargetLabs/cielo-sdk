<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\CreditCard\CreditCard;
use CieloSdk\Customer;
use CieloSdk\Exception\CieloApiException;
use CieloSdk\Exception\UnknownChargeResultException;
use CieloSdk\StoredCard\StoredCardChargeRequest;
use CieloSdk\StoredCard\StoredCardChargeStatus;
use CieloSdk\StoredCard\StoredCardRecurrence;
use DomainException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

final class StoredCardClientTest extends SdkTestCase
{
    private const CARD_TOKEN = 'a78297e6-5763-4bf5-86c9-ebf0f8c6a60e';
    private const PAYMENT_ID = 'a53b5574-8d96-41f2-b26f-d807f6cd5e8c';
    private const REFERENCE = '2212202619524513441';

    public function testStoreCardReturnsOnlyWhatCanBeShown(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->json(['CardToken' => self::CARD_TOKEN], 201)]));

        $storedCard = $sdk->storeCard($this->card(), 'Comprador Teste');

        $this->assertStringEndsWith('/1/card/', $this->lastRequestUri());
        $this->assertSame(self::CARD_TOKEN, $storedCard->cardToken);
        $this->assertSame('Visa', $storedCard->brand);
        $this->assertSame('1111', $storedCard->lastFourDigits);
        $this->assertSame('Cliente Teste', $storedCard->holderName);
        $this->assertSame('12/2030', $storedCard->expirationDate);
        $this->assertStringNotContainsString('4111111111111111', serialize($storedCard));
        $this->assertStringNotContainsString('"123"', serialize($storedCard));
    }

    public function testLastFourDigitsIgnoreWhatIsNotADigit(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->json(['CardToken' => self::CARD_TOKEN], 201)]));

        $this->assertSame('1111', $sdk->storeCard($this->card('4111 1111 1111 1111 '), 'Comprador')->lastFourDigits);
    }

    public function testStoreCardRefusesTheBrandNameThatCieloCannotCharge(): void
    {
        $this->expectException(DomainException::class);

        $this->sdk(new MockHandler([]))->storeCard(
            new CreditCard(
                holder: 'Cliente Teste',
                expirationDate: '12/2030',
                brand: 'Mastercard',
                number: '5555555555555557'
            ),
            'Comprador Teste'
        );
    }

    public function testStoreCardFailsWhenCieloDoesNotReturnTheToken(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->json([], 201)]));

        $this->expectException(DomainException::class);

        $sdk->storeCard($this->card(), 'Comprador Teste');
    }

    public function testPurchaseWithStoredCardIsInitiatedByTheCustomer(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard($this->chargeRequest());

        $this->assertSame('POST', $this->lastRequestMethod());
        $this->assertStringEndsWith('/1/sales', $this->lastRequestUri());
        $this->assertSame(
            [
                'MerchantOrderId' => self::REFERENCE,
                'Customer' => ['Name' => 'Comprador Teste'],
                'Payment' => [
                    'Type' => 'CreditCard',
                    'Amount' => 15700,
                    'Installments' => 3,
                    'Capture' => true,
                    'CreditCard' => [
                        'CardToken' => self::CARD_TOKEN,
                        'Brand' => 'Visa',
                        'CardOnFile' => ['Usage' => 'Used', 'Reason' => 'Unscheduled'],
                    ],
                ],
            ],
            $this->lastRequestJson()
        );
    }

    public function testSecurityCodeIsSentWhenThePersonHasJustTypedIt(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard(new StoredCardChargeRequest(
            reference: self::REFERENCE,
            amount: 15700,
            customer: new Customer('Comprador Teste'),
            cardToken: self::CARD_TOKEN,
            brand: 'Visa',
            securityCode: '123'
        ));

        $this->assertSame('123', $this->lastRequestJson()['Payment']['CreditCard']['SecurityCode']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mastercardNames(): array
    {
        return ['nome da Cielo' => ['Master'], 'nome do nosso backend' => ['MASTER']];
    }

    #[DataProvider('mastercardNames')]
    public function testMastercardTellsThatTheCustomerInitiatedThePurchase(string $brand): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard($this->chargeRequest(brand: $brand));

        $this->assertSame(
            ['Category' => 'C1', 'Subcategory' => 'CredentialsOnFile'],
            $this->lastRequestJson()['Payment']['InitiatedTransactionIndicator']
        );
    }

    public function testFirstRecurringPurchaseIsMarkedAsRecurringAndInitiatedByTheCustomer(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard($this->chargeRequest(
            brand: 'Master',
            installments: 1,
            recurrence: StoredCardRecurrence::first()
        ));

        $payment = $this->lastRequestJson()['Payment'];
        $this->assertTrue($payment['Recurrent']);
        $this->assertSame(['Usage' => 'Used', 'Reason' => 'Recurring'], $payment['CreditCard']['CardOnFile']);
        $this->assertSame(
            ['Category' => 'C1', 'Subcategory' => 'StandingOrder'],
            $payment['InitiatedTransactionIndicator']
        );
        $this->assertArrayNotHasKey('IssuerTransactionId', $payment);
        $this->assertArrayNotHasKey('OriginalRecurrentAmount', $payment);
        $this->assertArrayNotHasKey('TransactionLinkId', $payment);
    }

    public function testRecurringChargeIsLinkedToTheFirstOne(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard($this->chargeRequest(brand: 'Master', installments: 1, recurrence: $this->recurrence()));

        $payment = $this->lastRequestJson()['Payment'];
        $this->assertTrue($payment['Recurrent']);
        $this->assertSame('580027442382078', $payment['IssuerTransactionId']);
        $this->assertSame('Xk7pQ2mR-9wLz_4TbN8vCd', $payment['TransactionLinkId']);
        $this->assertSame(14900, $payment['OriginalRecurrentAmount']);
        $this->assertSame('Recurring', $payment['CreditCard']['CardOnFile']['Reason']);
        $this->assertSame(
            ['Category' => 'M1', 'Subcategory' => 'StandingOrder'],
            $payment['InitiatedTransactionIndicator']
        );
    }

    public function testRecurringChargeOutsideMastercardHasNoMastercardFields(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2)]));

        $sdk->chargeStoredCard($this->chargeRequest(
            installments: 1,
            recurrence: StoredCardRecurrence::next('580027442382078', 14900)
        ));

        $payment = $this->lastRequestJson()['Payment'];
        $this->assertArrayNotHasKey('InitiatedTransactionIndicator', $payment);
        $this->assertArrayNotHasKey('TransactionLinkId', $payment);
    }

    /**
     * @return array<string, array{StoredCardRecurrence}>
     */
    public static function recurrences(): array
    {
        return [
            'primeira compra' => [StoredCardRecurrence::first()],
            'cobrança seguinte' => [StoredCardRecurrence::next('580027442382078', 14900)],
        ];
    }

    #[DataProvider('recurrences')]
    public function testRecurringChargeCannotHaveInstallments(StoredCardRecurrence $recurrence): void
    {
        $this->expectException(DomainException::class);

        $this->chargeRequest(installments: 2, recurrence: $recurrence);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function invalidFirstPurchases(): array
    {
        return [
            'sem identificador' => ['', 14900],
            'valor zero' => ['580027442382078', 0],
            'valor negativo' => ['580027442382078', -14900],
        ];
    }

    #[DataProvider('invalidFirstPurchases')]
    public function testNextRecurringChargeNeedsTheDataOfTheFirstOne(string $identifier, int $amount): void
    {
        $this->expectException(DomainException::class);

        StoredCardRecurrence::next($identifier, $amount);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidReferences(): array
    {
        return [
            'vazia' => [''],
            'com hífen' => ['123-456'],
            'com quebra de linha no fim' => ["123\n"],
            'maior que 20 caracteres' => ['123456789012345678901'],
        ];
    }

    #[DataProvider('invalidReferences')]
    public function testRefusesReferenceThatCieloDoesNotAccept(string $reference): void
    {
        $this->expectException(DomainException::class);

        new StoredCardChargeRequest(
            reference: $reference,
            amount: 15700,
            customer: new Customer('Comprador Teste'),
            cardToken: self::CARD_TOKEN,
            brand: 'Visa'
        );
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidCharges(): array
    {
        return [
            'sem valor' => [['amount' => 0]],
            'sem parcela' => [['installments' => 0]],
            'sem token' => [['cardToken' => ' ']],
            'sem bandeira' => [['brand' => '']],
            'nome de bandeira que a Cielo não conhece' => [['brand' => 'MasterCard']],
            'CVV na cobrança automática' => [[
                'securityCode' => '123',
                'recurrence' => StoredCardRecurrence::next('580027442382078', 14900),
            ]],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalidCharges')]
    public function testRefusesInvalidChargeBeforeCallingCielo(array $changes): void
    {
        $this->expectException(DomainException::class);

        new StoredCardChargeRequest(...[
            'reference' => self::REFERENCE,
            'amount' => 15700,
            'customer' => new Customer('Comprador Teste'),
            'cardToken' => self::CARD_TOKEN,
            'brand' => 'Visa',
            ...$changes,
        ]);
    }

    public function testFirstRecurringPurchaseAcceptsTheSecurityCode(): void
    {
        $request = new StoredCardChargeRequest(
            reference: self::REFERENCE,
            amount: 15700,
            customer: new Customer('Comprador Teste'),
            cardToken: self::CARD_TOKEN,
            brand: 'Visa',
            securityCode: '123',
            recurrence: StoredCardRecurrence::first()
        );

        $this->assertSame('123', $request->toArray()['Payment']['CreditCard']['SecurityCode']);
    }

    public function testApprovedChargeBringsDataForSettlementAndNextCharges(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale(2, [
            'IssuerTransactionId' => '369505769000158',
            'TransactionLinkId' => 'dMUKT3W3pPgutkLr0k-L3U',
        ])]));

        $charge = $sdk->chargeStoredCard($this->chargeRequest());

        $this->assertSame(StoredCardChargeStatus::APPROVED, $charge->status);
        $this->assertSame(self::PAYMENT_ID, $charge->paymentId);
        $this->assertSame(self::REFERENCE, $charge->reference);
        $this->assertSame(15700, $charge->amount);
        $this->assertSame('1222045247138', $charge->tid);
        $this->assertSame('463285', $charge->nsu);
        $this->assertSame('590735', $charge->authorizationCode);
        $this->assertSame('369505769000158', $charge->issuerTransactionId);
        $this->assertSame('dMUKT3W3pPgutkLr0k-L3U', $charge->transactionLinkId);
    }

    public function testRejectedChargeTellsTheReason(): void
    {
        $sdk = $this->sdk(new MockHandler([
            $this->sale(3, ['ReturnCode' => '05', 'ReturnMessage' => 'Not Authorized']),
        ]));

        $charge = $sdk->chargeStoredCard($this->chargeRequest());

        $this->assertSame(StoredCardChargeStatus::REJECTED, $charge->status);
        $this->assertSame('05', $charge->responseCode);
        $this->assertSame('Not Authorized', $charge->message);
    }

    /**
     * @return array<string, array{int, StoredCardChargeStatus}>
     */
    public static function otherStatuses(): array
    {
        return [
            'não finalizada' => [0, StoredCardChargeStatus::PENDING],
            'autorizada sem captura' => [1, StoredCardChargeStatus::PENDING],
            'aguardando o banco' => [12, StoredCardChargeStatus::PENDING],
            'cancelada' => [10, StoredCardChargeStatus::CANCELLED],
            'estornada' => [11, StoredCardChargeStatus::CANCELLED],
            'abortada' => [13, StoredCardChargeStatus::CANCELLED],
        ];
    }

    #[DataProvider('otherStatuses')]
    public function testOnlyDeniedIsRejected(int $cieloStatus, StoredCardChargeStatus $expected): void
    {
        $sdk = $this->sdk(new MockHandler([$this->sale($cieloStatus)]));

        $this->assertSame($expected, $sdk->chargeStoredCard($this->chargeRequest())->status);
    }

    /**
     * @return array<string, array{Response|Throwable}>
     */
    public static function answersWithoutResult(): array
    {
        return [
            'timeout' => [new ConnectException('cURL error 28: timed out', new Request('POST', '/1/sales'))],
            'erro 500' => [new Response(500, [], 'Internal Server Error')],
            'erro 502' => [new Response(502, [], '<html>Bad Gateway</html>')],
            'corpo vazio' => [new Response(201, [], '')],
            'erro 408' => [new Response(408, [], '')],
            'erro 409' => [new Response(409, [], '')],
            'erro 429' => [new Response(429, [], '')],
        ];
    }

    #[DataProvider('answersWithoutResult')]
    public function testChargeWithoutAnswerIsUnknownAndNeverRejected(Response|Throwable $answer): void
    {
        $sdk = $this->sdk(new MockHandler([$answer]));

        try {
            $sdk->chargeStoredCard($this->chargeRequest());
            $this->fail('A cobrança sem resposta precisa ser sinalizada');
        } catch (UnknownChargeResultException $e) {
            $this->assertSame(self::REFERENCE, $e->reference);
            $this->assertNull($e->getPrevious());
        }
    }

    public function testInvalidRequestIsNotTreatedAsUnknown(): void
    {
        $sdk = $this->sdk(new MockHandler([
            $this->json([['Code' => 130, 'Message' => 'Could not get Credit Card']], 400),
        ]));

        try {
            $sdk->chargeStoredCard($this->chargeRequest());
            $this->fail('O erro de validação precisa chegar a quem chamou');
        } catch (CieloApiException $e) {
            $this->assertTrue($e->wasRefusedByApi());
            $this->assertSame('130: Could not get Credit Card', $e->getMessage());
        }
    }

    /**
     * @return array<string, array{int|string}>
     */
    public static function duplicatedReferenceCodes(): array
    {
        return ['número' => [302], 'texto' => ['302']];
    }

    #[DataProvider('duplicatedReferenceCodes')]
    public function testDuplicatedReferenceIsUnknownBecauseThereMayBeACharge(int|string $code): void
    {
        $sdk = $this->sdk(new MockHandler([
            $this->json([['Code' => $code, 'Message' => 'Sent MerchantOrderId is duplicated']], 400),
        ]));

        $this->expectException(UnknownChargeResultException::class);

        $sdk->chargeStoredCard($this->chargeRequest());
    }

    public function testFindsChargeByOurReference(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->paymentList(self::PAYMENT_ID), $this->sale(2)]));

        $charge = $sdk->findChargeByReference(self::REFERENCE);

        $this->assertSame(StoredCardChargeStatus::APPROVED, $charge?->status);
        $this->assertSame(self::REFERENCE, $charge?->reference);
        $this->assertSame(15700, $charge?->amount);
        $this->assertStringContainsString('merchantOrderId=' . self::REFERENCE, $this->requestUriAt(0));
        $this->assertStringEndsWith('/1/sales/' . self::PAYMENT_ID, $this->requestUriAt(1));
    }

    /**
     * @return array<string, array{Response}>
     */
    public static function answersThatConfirmThereIsNoCharge(): array
    {
        return [
            'não encontrada' => [new Response(404, [], '')],
            'lista vazia' => [new Response(200, [], '{"ReasonCode":0,"Payments":[]}')],
        ];
    }

    #[DataProvider('answersThatConfirmThereIsNoCharge')]
    public function testReturnsNullWhenCieloHasNoChargeWithTheReference(Response $answer): void
    {
        $sdk = $this->sdk(new MockHandler([$answer]));

        $this->assertNull($sdk->findChargeByReference(self::REFERENCE));
    }

    /**
     * @return array<string, array{list<Response|Throwable>}>
     */
    public static function inconclusiveSearches(): array
    {
        $timeout = new ConnectException('cURL error 28: timed out', new Request('GET', '/1/sales'));
        $found = new Response(200, [], '{"ReasonCode":0,"Payments":[{"PaymentId":"id-1"}]}');
        $twice = new Response(200, [], '{"ReasonCode":0,"Payments":[{"PaymentId":"id-1"},{"PaymentId":"id-2"}]}');

        return [
            'timeout na busca' => [[$timeout]],
            'credencial recusada' => [[new Response(401, [], '')]],
            'resposta sem a lista' => [[new Response(200, [], '')]],
            'duas cobranças' => [[$twice]],
            'cobrança sem id' => [[new Response(200, [], '{"ReasonCode":0,"Payments":[{}]}')]],
            'timeout no detalhe' => [[$found, $timeout]],
            'detalhe não encontrado' => [[$found, new Response(404, [], '')]],
            'detalhe vazio' => [[$found, new Response(200, [], '')]],
            'detalhe de outra referência' => [[
                $found,
                new Response(200, [], '{"MerchantOrderId":"999","Payment":{"PaymentId":"id-1","Status":2}}'),
            ]],
        ];
    }

    /**
     * @param list<Response|Throwable> $answers
     */
    #[DataProvider('inconclusiveSearches')]
    public function testInconclusiveSearchNeverSaysTheChargeDoesNotExist(array $answers): void
    {
        $sdk = $this->sdk(new MockHandler($answers));

        $this->expectException(UnknownChargeResultException::class);

        $sdk->findChargeByReference(self::REFERENCE);
    }

    /**
     * @param array<array-key, mixed> $body
     */
    private function json(array $body, int $status = 200): Response
    {
        return new Response($status, [], json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function paymentList(string $paymentId): Response
    {
        return $this->json(['ReasonCode' => 0, 'Payments' => [['PaymentId' => $paymentId]]]);
    }

    /**
     * @param array<string, mixed> $payment
     */
    private function sale(int $status, array $payment = []): Response
    {
        return $this->json([
            'MerchantOrderId' => self::REFERENCE,
            'Payment' => [
                'PaymentId' => self::PAYMENT_ID,
                'Tid' => '1222045247138',
                'ProofOfSale' => '463285',
                'AuthorizationCode' => '590735',
                'Status' => $status,
                'Amount' => 15700,
                'ReturnCode' => '6',
                'ReturnMessage' => 'Operation Successful',
                ...$payment,
            ],
        ], 201);
    }

    private function card(string $number = '4111 1111 1111 1111'): CreditCard
    {
        return new CreditCard(
            holder: 'Cliente Teste',
            expirationDate: '12/2030',
            brand: 'Visa',
            number: $number,
            securityCode: '123'
        );
    }

    private function recurrence(): StoredCardRecurrence
    {
        return StoredCardRecurrence::next('580027442382078', 14900, 'Xk7pQ2mR-9wLz_4TbN8vCd');
    }

    private function chargeRequest(
        string $brand = 'Visa',
        int $installments = 3,
        ?StoredCardRecurrence $recurrence = null
    ): StoredCardChargeRequest {
        return new StoredCardChargeRequest(
            reference: self::REFERENCE,
            amount: 15700,
            customer: new Customer('Comprador Teste'),
            cardToken: self::CARD_TOKEN,
            brand: $brand,
            installments: $installments,
            recurrence: $recurrence
        );
    }
}
