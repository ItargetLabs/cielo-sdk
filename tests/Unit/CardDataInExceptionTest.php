<?php

declare(strict_types=1);

namespace CieloSdk\Tests\Unit;

use CieloSdk\Cielo;
use CieloSdk\CreditCard\CreditCard;
use CieloSdk\CreditCard\CreditCardRequest;
use CieloSdk\Customer;
use CieloSdk\Exception\CieloApiException;
use CieloSdk\StoredCard\StoredCardChargeRequest;
use Closure;
use DomainException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use Throwable;

final class CardDataInExceptionTest extends SdkTestCase
{
    private const CARD_NUMBER = '4111111111111111';
    private const SECURITY_CODE = '987';
    private const MERCHANT_KEY = 'XKGHUBSBKIRXKAVPSKWLVXYCLVJUGTNZLIHPUSYV';

    /**
     * @return array<string, array{Closure(Cielo): mixed}>
     */
    public static function callsWithCardData(): array
    {
        $card = new CreditCard('Cliente Teste', '12/2030', 'Visa', self::CARD_NUMBER, self::SECURITY_CODE);
        $customer = new Customer('Comprador Teste');

        return [
            'pagar' => [static fn (Cielo $sdk) => $sdk->createCreditCardPayment(new CreditCardRequest(
                merchantOrderId: '2212202619524513441',
                amount: 15700,
                customer: $customer,
                creditCard: $card
            ))],
            'gerar token' => [static fn (Cielo $sdk) => $sdk->createCardToken($card, 'Comprador Teste')],
            'validar cartão' => [static fn (Cielo $sdk) => $sdk->zeroAuth($card)],
            'guardar cartão' => [static fn (Cielo $sdk) => $sdk->storeCard($card, 'Comprador Teste')],
            'cobrar cartão salvo' => [static fn (Cielo $sdk) => $sdk->chargeStoredCard(new StoredCardChargeRequest(
                reference: '2212202619524513441',
                amount: 15700,
                customer: $customer,
                cardToken: 'a78297e6-5763-4bf5-86c9-ebf0f8c6a60e',
                brand: 'Visa',
                securityCode: self::SECURITY_CODE
            ))],
        ];
    }

    /**
     * @param Closure(Cielo): mixed $call
     */
    #[DataProvider('callsWithCardData')]
    public function testExceptionDoesNotCarryTheRequest(Closure $call): void
    {
        $error = $this->errorOf($call, new Response(400, [], '[{"Code":126,"Message":"Credit Card Expiration Date"}]'));

        $this->assertNotInstanceOf(CieloApiException::class, $error->getPrevious());
        $this->assertFalse(method_exists((object) $error->getPrevious(), 'getRequest'));
    }

    public function testCauseIsStillAGuzzleErrorForWhoeverClassifiesTheLog(): void
    {
        $call = self::callsWithCardData()['pagar'][0];
        $timeout = new ConnectException('cURL error 28: timed out', new Request('POST', '/1/sales'));

        foreach ([new Response(400, [], ''), new Response(500, [], ''), $timeout] as $answer) {
            $this->assertInstanceOf(TransferException::class, $this->errorOf($call, $answer)->getPrevious());
        }
    }

    /**
     * @param Closure(Cielo): mixed $call
     */
    #[RequiresPhp('>= 8.2')]
    #[DataProvider('callsWithCardData')]
    public function testTraceDoesNotShowTheCard(Closure $call): void
    {
        $original = (string) ini_set('zend.exception_ignore_args', '0');
        $error = $this->errorOf($call, new Response(400, [], '[]'));
        ini_set('zend.exception_ignore_args', $original);
        $text = '';
        for ($current = $error; $current !== null; $current = $current->getPrevious()) {
            $text .= print_r($this->argumentsOfTheSdk($current), true);
        }

        $this->assertStringNotContainsString(self::CARD_NUMBER, $text);
        $this->assertStringNotContainsString(self::SECURITY_CODE, $text);
        $this->assertStringNotContainsString(self::MERCHANT_KEY, $text);
    }

    #[RequiresPhp('>= 8.2')]
    public function testRefusedChargeDoesNotShowTheSecurityCode(): void
    {
        $original = (string) ini_set('zend.exception_ignore_args', '0');
        try {
            new StoredCardChargeRequest(
                reference: '2212202619524513441',
                amount: 15700,
                customer: new Customer('Comprador Teste'),
                cardToken: 'a78297e6-5763-4bf5-86c9-ebf0f8c6a60e',
                brand: 'Visa',
                installments: 0,
                securityCode: self::SECURITY_CODE
            );
            $this->fail('A cobrança sem parcela precisa ser recusada');
        } catch (DomainException $e) {
            $arguments = print_r($this->argumentsOfTheSdk($e), true);
            $this->assertStringNotContainsString(self::SECURITY_CODE, $arguments);
        } finally {
            ini_set('zend.exception_ignore_args', $original);
        }
    }

    /**
     * @return list<mixed>
     */
    private function argumentsOfTheSdk(Throwable $error): array
    {
        $calls = array_filter(
            $error->getTrace(),
            static fn (array $frame): bool => str_starts_with($frame['class'] ?? '', 'CieloSdk\\')
                && !str_starts_with($frame['class'] ?? '', 'CieloSdk\\Tests\\')
        );
        $this->assertNotEmpty($calls);

        return array_column($calls, 'args');
    }

    /**
     * @param Closure(Cielo): mixed $call
     */
    private function errorOf(Closure $call, Response|Throwable $answer): CieloApiException
    {
        try {
            $call($this->sdk(new MockHandler([$answer])));
        } catch (CieloApiException $e) {
            return $e;
        }
        $this->fail('A chamada precisa falhar');
    }
}
