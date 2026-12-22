<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Tests\Unit;

use Pennylane\Sdk\Model\InvoiceLine;
use Pennylane\Sdk\Model\NewCustomerInvoice;
use Pennylane\Sdk\Pennylane;
use PHPUnit\Framework\TestCase;

final class CustomerInvoicesTest extends TestCase
{
    public function testADraftIsCreatedWithItsExternalReferenceAndItsAmountsAsStrings(): void
    {
        $http = (new FakeHttpClient())->answer(201, self::invoice(7, 'SALE-12', true));
        $pennylane = new Pennylane('token-1', $http, $http->factory, $http->factory);

        $invoice = $pennylane->customerInvoices()->createDraft(new NewCustomerInvoice(
            42,
            new \DateTimeImmutable('2026-12-22'),
            new \DateTimeImmutable('2027-01-21'),
            [new InvoiceLine('Consulting', 1, '1250.00', 'FR_200', 'piece', 'Two days on site', substance: InvoiceLine::SERVICES)],
            'SALE-12',
            language: 'fr_FR',
            specialMention: 'Mention légale',
            saleType: 'services',
        ));

        $request = $http->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://app.pennylane.com/api/external/v2/customer_invoices', (string) $request->getUri());
        self::assertSame('Bearer token-1', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'customer_id' => 42,
            'date' => '2026-12-22',
            'deadline' => '2027-01-21',
            'draft' => true,
            'currency' => 'EUR',
            'language' => 'fr_FR',
            'special_mention' => 'Mention légale',
            'sale_type' => 'services',
            'external_reference' => 'SALE-12',
            'invoice_lines' => [['label' => 'Consulting', 'quantity' => 1, 'raw_currency_unit_price' => '1250.00', 'vat_rate' => 'FR_200', 'unit' => 'piece', 'description' => 'Two days on site', 'substance' => 'services']],
        ], $http->lastBody());

        self::assertSame(7, $invoice->id);
        self::assertTrue($invoice->draft);
        self::assertSame('SALE-12', $invoice->externalReference);
        self::assertSame('1500.00', $invoice->currencyAmount);
        self::assertSame(42, $invoice->customerId);
    }

    public function testTheSubstanceOfALineIsGoodsOrServices(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new InvoiceLine('Consulting', 1, '10.00', 'FR_200', substance: 'art');
    }

    public function testAnInvoiceIsFoundByItsExactExternalReference(): void
    {
        $http = (new FakeHttpClient())->answer(200, ['has_more' => false, 'next_cursor' => null, 'items' => [self::invoice(5, 'SALE-120', false), self::invoice(6, 'SALE-12', true)]]);
        $pennylane = new Pennylane('token-1', $http, $http->factory, $http->factory);

        $invoice = $pennylane->customerInvoices()->findByExternalReference('SALE-12');

        self::assertSame(6, $invoice?->id);
        self::assertSame('GET', $http->lastRequest()->getMethod());
        self::assertSame('/api/external/v2/customer_invoices', $http->lastRequest()->getUri()->getPath());
        self::assertSame(['filter' => '[{"field":"external_reference","operator":"eq","value":"SALE-12"}]', 'limit' => '100'], $http->lastQuery());
    }

    public function testAnInvoiceWithAnotherReferenceIsNotTakenForTheOneLookedFor(): void
    {
        $http = (new FakeHttpClient())->answer(200, ['has_more' => true, 'next_cursor' => 'abc', 'items' => [self::invoice(5, 'SALE-1', false)]]);

        self::assertNull((new Pennylane('token-1', $http, $http->factory, $http->factory))->customerInvoices()->findByExternalReference('SALE-12'));
    }

    public function testADraftIsFinalized(): void
    {
        $http = (new FakeHttpClient())->answer(200, self::invoice(7, 'SALE-12', false));

        $invoice = (new Pennylane('token-1', $http, $http->factory, $http->factory))->customerInvoices()->finalize(7);

        self::assertSame(['PUT', '/api/external/v2/customer_invoices/7/finalize', ''], [$http->lastRequest()->getMethod(), $http->lastRequest()->getUri()->getPath(), (string) $http->lastRequest()->getBody()]);
        self::assertFalse($invoice->draft);
        self::assertSame('F2026-7', $invoice->invoiceNumber);
    }

    public function testAPageCarriesItsCursor(): void
    {
        $http = (new FakeHttpClient())->answer(200, ['has_more' => true, 'next_cursor' => 'abc', 'items' => [self::invoice(5, 'SALE-1', false)]]);

        $page = (new Pennylane('token-1', $http, $http->factory, $http->factory))->customerInvoices()->list([], 'xyz', 50);

        self::assertTrue($page->hasMore);
        self::assertSame('abc', $page->nextCursor);
        self::assertCount(1, $page->items);
        self::assertSame(['cursor' => 'xyz', 'limit' => '50'], $http->lastQuery());
    }

    public function testAnInvoiceNeedsALineAndADeadlineAfterItsDate(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new NewCustomerInvoice(42, new \DateTimeImmutable('2026-12-22'), new \DateTimeImmutable('2026-12-21'), [new InvoiceLine('Consulting', 1, '10.00', 'FR_200')]);
    }

    public function testAPriceIsADecimalString(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InvoiceLine('Consulting', 1, '1 250,00', 'FR_200');
    }

    /**
     * @return array<string, mixed>
     */
    private static function invoice(int $id, string $reference, bool $draft): array
    {
        return [
            'id' => $id,
            'label' => null,
            'invoice_number' => $draft ? null : 'F2026-'.$id,
            'currency' => 'EUR',
            'amount' => '1500.00',
            'currency_amount' => '1500.00',
            'currency_amount_before_tax' => '1250.00',
            'currency_tax' => '250.00',
            'date' => '2026-12-22',
            'draft' => $draft,
            'status' => $draft ? 'draft' : 'upcoming',
            'customer' => ['id' => 42, 'url' => 'https://app.pennylane.com/api/external/v2/customers/42'],
            'external_reference' => $reference,
        ];
    }
}
