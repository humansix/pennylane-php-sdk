<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

/**
 * A customer invoice to create as a draft (`POST /customer_invoices` with
 * `draft: true`). Finalizing it, which numbers it and makes it final, is
 * left to a person in Pennylane: without `draft: true` Pennylane would
 * create a finalized invoice.
 *
 * The external reference is the caller's key against duplicates:
 * Pennylane keeps it unique, and a list can be filtered on it.
 */
final class NewCustomerInvoice
{
    /**
     * @param list<InvoiceLine> $lines
     */
    public function __construct(
        public readonly int $customerId,
        public readonly \DateTimeImmutable $date,
        public readonly \DateTimeImmutable $deadline,
        public readonly array $lines,
        public readonly ?string $externalReference = null,
        public readonly string $currency = 'EUR',
        public readonly ?string $language = null,
        public readonly ?string $subject = null,
        public readonly ?string $specialMention = null,
        public readonly ?string $label = null,
    ) {
        if ([] === $lines) {
            throw new \InvalidArgumentException('A customer invoice needs at least one line.');
        }

        if ($deadline < $date) {
            throw new \InvalidArgumentException('The deadline of a customer invoice cannot come before its date.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'customer_id' => $this->customerId,
            'date' => $this->date->format('Y-m-d'),
            'deadline' => $this->deadline->format('Y-m-d'),
            'draft' => true,
            'currency' => $this->currency,
            'language' => $this->language,
            'pdf_invoice_subject' => $this->subject,
            'special_mention' => $this->specialMention,
            'label' => $this->label,
            'external_reference' => $this->externalReference,
            'invoice_lines' => array_map(static fn (InvoiceLine $line): array => $line->toArray(), $this->lines),
        ], static fn (mixed $value): bool => null !== $value);
    }
}
