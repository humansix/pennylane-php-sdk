<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Resource;

use Pennylane\Sdk\Exception\PennylaneException;
use Pennylane\Sdk\Filter;
use Pennylane\Sdk\Http\Transport;
use Pennylane\Sdk\Http\Values;
use Pennylane\Sdk\Model\CustomerInvoice;
use Pennylane\Sdk\Model\NewCustomerInvoice;
use Pennylane\Sdk\Page;

/**
 * The customer invoices and credit notes of the company
 * (scopes `customer_invoices:readonly`, `customer_invoices:all`).
 *
 * Invoices are created as drafts only; finalize() turns a draft into an
 * invoice for good.
 */
final class CustomerInvoices
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * @param list<Filter> $filters
     *
     * @return Page<CustomerInvoice>
     *
     * @throws PennylaneException
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 20): Page
    {
        $data = $this->transport->send('GET', 'customer_invoices', ['filter' => Filter::encode(...$filters), 'cursor' => $cursor, 'limit' => $limit]);

        return new Page(array_map(CustomerInvoice::fromArray(...), Values::items($data)), true === ($data['has_more'] ?? false), Values::optionalString($data, 'next_cursor'));
    }

    /**
     * The invoice bearing exactly this external reference, if any: an
     * invoice the filter would let through with another reference is not
     * taken for it.
     *
     * @throws PennylaneException
     */
    public function findByExternalReference(string $externalReference): ?CustomerInvoice
    {
        foreach ($this->list([Filter::eq('external_reference', $externalReference)], null, 100)->items as $invoice) {
            if ($invoice->externalReference === $externalReference) {
                return $invoice;
            }
        }

        return null;
    }

    /**
     * @throws PennylaneException
     */
    public function get(int $id): CustomerInvoice
    {
        return CustomerInvoice::fromArray($this->transport->send('GET', 'customer_invoices/'.$id));
    }

    /**
     * Creates the invoice as a draft. Sent once: when the outcome is
     * unknown (PennylaneException::isOutcomeUnknown()), look for the
     * external reference before trying again.
     *
     * @throws PennylaneException
     */
    public function createDraft(NewCustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::fromArray($this->transport->send('POST', 'customer_invoices', [], $invoice->toArray()));
    }

    /**
     * Turns a draft into a finalized invoice: Pennylane numbers it, and it
     * can no longer be edited. Not to be undone. When the outcome is
     * unknown, get() says whether the invoice is still a draft.
     *
     * @throws PennylaneException
     */
    public function finalize(int $id): CustomerInvoice
    {
        return CustomerInvoice::fromArray($this->transport->send('PUT', 'customer_invoices/'.$id.'/finalize'));
    }
}
