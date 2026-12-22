# SDK PHP Cielo

SDK de integração com a [API E-commerce Cielo](https://docs.cielo.com.br/ecommerce-cielo/reference/criar-pagamento-credito): cartão de crédito, consulta, captura, cancelamento, Zero Auth, tokenização e parser do Post de Notificação.

## Funcionalidades

- Cartão de crédito: autorização com captura automática ou posterior (inclui parcelamento e `CardToken`)
- Captura total ou parcial (`PUT /1/sales/{PaymentId}/capture`)
- Cancelamento e estorno (`void` / `refund`) total ou parcial por `PaymentId` ou `MerchantOrderId`
- Consulta por `PaymentId`, `Tid` e `MerchantOrderId` (API de query)
- Zero Auth (validação de cartão) e tokenização (Cartão Protegido)
- Cartão salvo: guardar, cobrar sem digitar de novo e consultar pela nossa referência
- Parser do Post de Notificação
- Mapeamento dos status transacionais da Cielo

## Requisitos

- PHP >= 8.1
- Guzzle HTTP

## Instalação

```bash
composer require devsitarget/sdk-cielo-php
```

## Configuração

```php
<?php

use CieloSdk\Cielo;
use CieloSdk\Environment;
use CieloSdk\Store;

$store = new Store(
    merchantId: 'SEU_MERCHANT_ID',
    merchantKey: 'SEU_MERCHANT_KEY',
    environment: Environment::sandbox() // ou Environment::production()
);

$cielo = new Cielo($store);
```

Valores monetários são sempre enviados em **centavos** (`int`), como exige a API Cielo (`Amount = 15700` equivale a R$ 157,00).

## Uso básico

### Criar pagamento com cartão de crédito (captura automática)

```php
<?php

use CieloSdk\Address;
use CieloSdk\CreditCard\CreditCard;
use CieloSdk\CreditCard\CreditCardRequest;
use CieloSdk\Customer;

$sale = $cielo->createCreditCardPayment(new CreditCardRequest(
    merchantOrderId: '2017051001',
    amount: 15700,
    customer: new Customer(
        name: 'Aline de Souza',
        email: 'aline@email.com',
        identity: '12345678909',
        address: new Address(
            street: 'Alameda Xingu',
            number: '512',
            zipCode: '12345987',
            city: 'São Paulo',
            state: 'SP'
        )
    ),
    creditCard: new CreditCard(
        holder: 'Aline de Souza',
        expirationDate: '12/2035',
        brand: 'Visa',
        number: '4091688625337641',
        securityCode: '333'
    ),
    installments: 1,
    capture: true,
    softDescriptor: 'LojaTeste'
));

// $sale->paymentId, $sale->tid, $sale->status, $sale->proofOfSale, $sale->authorizationCode
```

### Autorizar agora e capturar depois

Envie `capture: false` na criação e chame `capture()` com o `PaymentId` retornado:

```php
$sale = $cielo->createCreditCardPayment(new CreditCardRequest(
    merchantOrderId: '2017051001',
    amount: 15700,
    customer: $customer,
    creditCard: $creditCard,
    capture: false
));

$captured = $cielo->capture($sale->paymentId);           // total
$captured = $cielo->capture($sale->paymentId, 5000);     // parcial (centavos)
```

### Cancelamento e estorno

Na API Cielo, **cancelamento** e **estorno** usam o mesmo endpoint (`PUT /1/sales/{PaymentId}/void`). O que muda é o momento:

- até 23h59 do dia da autorização → status `Voided` (10), cancelamento
- depois disso → status `Refunded` (11), estorno

`refund()` é alias de `void()`. Aceitam `PaymentId` ou `acquirerTid` (Tid). A Cielo só cancela por `PaymentId`; se vier só o Tid, o SDK consulta a transação e resolve o identificador.

```php
$voided = $cielo->void($sale->paymentId);                          // total
$voided = $cielo->refund($sale->paymentId);                        // por PaymentId
$voided = $cielo->refund(acquirerTid: $sale->tid);                 // por Tid da adquirente
$voided = $cielo->refundByTid($sale->tid, 3000);                   // parcial via Tid
$voided = $cielo->void($sale->paymentId, null, 'HighRisk');        // motivo fraude
$voided = $cielo->refundByMerchantOrderId('2017051001', 15700);
```

### Consultar transação

```php
$sale = $cielo->getSale($sale->paymentId);
$sale = $cielo->getSaleByTid($sale->tid);
$list = $cielo->getSalesByMerchantOrderId('2017051001');
$status = $cielo->checkPaymentStatus($sale->paymentId);
```

A consulta usa a API de query (`apiquerysandbox` / `apiquery`), distinta da API transacional.

### Zero Auth e tokenização

```php
$validation = $cielo->zeroAuth($creditCard);
if ($validation->valid) {
    $token = $cielo->createCardToken($creditCard, 'Aline de Souza');
    // $token->cardToken
}
```

Pagamento com cartão já tokenizado:

```php
$sale = $cielo->createCreditCardPayment(new CreditCardRequest(
    merchantOrderId: '2017051001',
    amount: 15700,
    customer: $customer,
    creditCard: new CreditCard(
        holder: 'Aline de Souza',
        expirationDate: '12/2035',
        brand: 'Visa',
        securityCode: '333',
        cardToken: $token->cardToken
    )
));
```

### Cartão salvo

O número do cartão nunca volta do SDK. Guarde só o que `StoredCard` devolve.

```php
use CieloSdk\Exception\UnknownChargeResultException;
use CieloSdk\StoredCard\StoredCardChargeRequest;
use CieloSdk\StoredCard\StoredCardRecurrence;

// 1. Guardar no cofre da Cielo, depois do aceite da pessoa
$storedCard = $cielo->storeCard($creditCard, 'Aline de Souza');

// 2. Cobrar: a referência é o nosso número da venda, um por tentativa
try {
    $charge = $cielo->chargeStoredCard(new StoredCardChargeRequest(
        reference: '2212202610153012345',
        amount: 15700,
        customer: $customer,
        cardToken: $storedCard->cardToken,
        brand: $storedCard->brand,
        securityCode: '333', // só quando a pessoa acabou de digitar
        recurrence: StoredCardRecurrence::first() // só quando a pessoa autorizou as próximas cobranças
    ));
} catch (UnknownChargeResultException $e) {
    // 3. Sem resposta: consultar, nunca cobrar de novo
    $charge = $cielo->findChargeByReference($e->reference);
}
if ($charge?->issuerTransactionId === null) {
    return; // cobrança não encontrada ou sem o identificador: não há como ligar as próximas
}

// 4. Cobrança automática, ligada à primeira compra pelos identificadores que ela devolveu
$next = $cielo->chargeStoredCard(new StoredCardChargeRequest(
    reference: '2212202710153012345',
    amount: 16900,
    customer: $customer,
    cardToken: $storedCard->cardToken,
    brand: $storedCard->brand,
    recurrence: StoredCardRecurrence::next(
        issuerTransactionId: $charge->issuerTransactionId,
        originalAmount: 15700,
        transactionLinkId: $charge->transactionLinkId
    )
));
```

| Situação | O que o SDK faz |
|---|---|
| Aprovada, recusada, pendente ou cancelada | Devolve `StoredCardCharge` com o `status` |
| A Cielo não aceitou a requisição (400, 401, 403, 404 ou 405) | Lança `CieloApiException`; nada foi cobrado |
| Timeout, referência já usada (302), qualquer outro erro ou resposta incompleta | Lança `UnknownChargeResultException`; consulte pela referência |

Observações:
- **No sandbox, a Cielo aceitou duas cobranças com a mesma referência.** A [tabela de erros](https://docs.cielo.com.br/ecommerce-cielo/docs/api-codes) tem o código 302, de referência repetida, mas não conte com ele: a trava contra cobrança dupla é de quem chama.
- Só `REJECTED` ou `CANCELLED` liberam nova tentativa, com outra referência. `PENDING` não é recusa: consulte de novo. Uma venda não finalizada (status 0) ainda pode ser aprovada em alguns minutos, a menos que a loja tenha a [Garantia de Cancelamento](https://docs.cielo.com.br/ecommerce-cielo/docs/garantia-de-cancelamento).
- `findChargeByReference` devolve `null` só quando a Cielo confirma que não há cobrança. Logo depois de um timeout, espere e consulte de novo antes de concluir que não cobrou. A consulta alcança três meses.
- A Cielo não documenta como remover um `CardToken` do cofre, por isso o SDK não tem esse método.
- `issuerTransactionId` pode vir nulo. Marque a primeira compra com `StoredCardRecurrence::first()`: no sandbox, a compra avulsa não devolveu o identificador, e sem ele não há como ligar as cobranças seguintes.
- Cobrança recorrente é sempre em uma parcela, inclusive a primeira.
- Na Mastercard, guarde também o `transactionLinkId` da primeira compra: o envio passa a ser obrigatório em 01/04/2027.
- A bandeira Mastercard se chama `Master` na Cielo; `mastercard` é recusado antes do envio.
- `CardOnFile.Reason` é [obrigatório quando `Usage` é `Used`](https://docs.cielo.com.br/gateway/docs/card-on-file). Sem ele, o sandbox devolve o erro 281.
- `CardOnFile.Usage` vai sempre como `Used`, como pede a página de [recorrência própria](https://docs.cielo.com.br/ecommerce-cielo/reference/criar-recorr%C3%AAncia-pr%C3%B3pria) para venda com `CardToken`. A página de Card on File fala em `First` no primeiro uso; falta a Cielo confirmar.
- Se `storeCard` ficar sem resposta, pode chamar de novo: nada é cobrado.

### Post de Notificação

```php
$parsed = Cielo::parseNotification($payload);
// $parsed['paymentId'], $parsed['changeType'], $parsed['changeTypeDescription']
$sale = $cielo->getSale($parsed['paymentId']);
```

## Status transacionais

| Código | Enum | Descrição |
|--------|------|-----------|
| 0 | `NotFinished` | Aguardando atualização de status |
| 1 | `Authorized` | Autorizado, apto a capturar |
| 2 | `PaymentConfirmed` | Confirmado / capturado |
| 3 | `Denied` | Negado pelo autorizador |
| 10 | `Voided` | Cancelado |
| 11 | `Refunded` | Estornado após o dia da autorização |
| 12 | `Pending` | Aguardando instituição financeira |
| 13 | `Aborted` | Abortado por falha ou antifraude |
| 20 | `Scheduled` | Recorrência agendada |

## Docker

```bash
make build
make up
make install
make test
make phpstan
make cs-check
make shell
```

Variáveis de ambiente em `env.example`: `CIELO_MERCHANT_ID`, `CIELO_MERCHANT_KEY`, `CIELO_ENVIRONMENT`.

## Estrutura

```
src/Cielo/
  Cielo.php                 # Facade
  CieloBaseClient.php       # HTTP (Guzzle) + headers MerchantId/MerchantKey
  Store.php / Environment.php
  CreditCard/               # Criação, captura e cancelamento
  Query/                    # Consultas na API de query
  Card/                     # Zero Auth e CardToken
  StoredCard/               # Cartão salvo
  Notification/             # Parser do webhook
```
