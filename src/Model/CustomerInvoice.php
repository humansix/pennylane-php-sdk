<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

use Pennylane\Sdk\Http\Values;

/**
 * A customer invoice as Pennylane holds it. Amounts are decimal strings,
 * in the currency of the invoice.
 */
final class CustomerInvoice
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $invoiceNumber,
        public readonly ?string $externalReference,
        public readonly bool $draft,
        public readonly ?string $status,
        public readonly string $currency,
        public readonly string $currencyAmount,
        public readonly string $currencyAmountBeforeTax,
        public readonly string $currencyTax,
        public readonly ?int $customerId,
        public readonly ?string $date,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Values::int($data, 'id'),
            Values::optionalString($data, 'invoice_number'),
            Values::optionalString($data, 'external_reference'),
            Values::bool($data, 'draft'),
            Values::optionalString($data, 'status'),
            Values::string($data, 'currency'),
            Values::string($data, 'currency_amount'),
            Values::string($data, 'currency_amount_before_tax'),
            Values::string($data, 'currency_tax'),
            Values::linkedId($data, 'customer'),
            Values::optionalString($data, 'date'),
        );
    }
}
