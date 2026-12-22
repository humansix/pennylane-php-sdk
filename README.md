# Pennylane PHP SDK

PHP client for the [Pennylane Company API v2](https://pennylane.readme.io/), with a company API token.

Version 2 replaces version 1, written for the API v1 that Pennylane retired at the end of 2025. It covers:

- the token check (`GET /me`);
- the customers: list, filter, get, and create a person or a company;
- the customer invoices: list, filter, get, create a draft, and finalize a draft.

Invoices are created as drafts only. `finalize()` numbers a draft and makes it final: it can no longer be edited.

## Requirements

- PHP 8.2 or later.
- A PSR-18 HTTP client and PSR-17 factories. Symfony's `Psr18Client` provides all three at once.

## Installation

```bash
composer require humansix/pennylane-php-sdk:^2.0
```

## Usage

```php
use Pennylane\Sdk\Model\Address;
use Pennylane\Sdk\Model\InvoiceLine;
use Pennylane\Sdk\Model\NewCustomerInvoice;
use Pennylane\Sdk\Model\NewIndividualCustomer;
use Pennylane\Sdk\Pennylane;
use Symfony\Component\HttpClient\Psr18Client;

$pennylane = new Pennylane($token, new Psr18Client());

$customer = $pennylane->customers()->findByExternalReference('contact-1')
    ?? $pennylane->customers()->createIndividual(new NewIndividualCustomer(
        'Jeanne', 'Martin',
        new Address('1 rue de la Paix', '75002', 'Paris', 'FR'),
        ['jeanne@example.com'],
        'contact-1',
    ));

$invoice = $pennylane->customerInvoices()->findByExternalReference('SALE-12')
    ?? $pennylane->customerInvoices()->createDraft(new NewCustomerInvoice(
        $customer->id,
        new DateTimeImmutable('today'),
        new DateTimeImmutable('+30 days'),
        [new InvoiceLine('Consulting', 2, '100.00', 'FR_200')],
        'SALE-12',
    ));
```

### Amounts and VAT

Amounts are decimal strings (`"1250.00"`), unit prices before tax. The VAT rate is one of Pennylane's codes (`FR_200`, `FR_55`, `exempt`…), given in the reference of the endpoint.

For goods, give `substance: InvoiceLine::GOODS` to each line and `saleType: 'goods'` to the invoice: otherwise Pennylane may take the sale for services.

### Errors

A refusal throws `Pennylane\Sdk\Exception\PennylaneException`. It carries:

- `status`: the HTTP status, or 0 when Pennylane could not be reached;
- `errorCode`: Pennylane's error code, such as `unprocessable_entity`;
- `retryAfter`: on a 429, the number of seconds to wait.

The exception never carries the body or the message of the answer, because they may repeat the personal data that was sent.

### Retries

A request is sent once and never retried by the SDK. When `isOutcomeUnknown()` is true (Pennylane out of reach, a 5xx, an unreadable answer), a creation may still have been applied. Look the object up by its external reference before sending it again.

Pennylane allows 25 requests every 5 seconds per token.

## Tests and quality

```bash
composer test           # unit tests, nothing reaches Pennylane
composer phpstan        # level 9
composer cs             # code style (@Symfony)
```
