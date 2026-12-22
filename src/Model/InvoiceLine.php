<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

/**
 * A line of a customer invoice given in full, without a product of the
 * catalogue. The unit price is before tax, as a decimal string (up to six
 * decimals): Pennylane takes amounts as strings.
 */
final class InvoiceLine
{
    public function __construct(
        public readonly string $label,
        public readonly int|float $quantity,
        public readonly string $unitPriceBeforeTax,
        public readonly string $vatRate,
        public readonly string $unit = 'piece',
        public readonly ?string $description = null,
        public readonly ?int $ledgerAccountId = null,
    ) {
        if ('' === trim($label)) {
            throw new \InvalidArgumentException('An invoice line needs a label.');
        }

        if ($quantity <= 0) {
            throw new \InvalidArgumentException('An invoice line needs a positive quantity.');
        }

        if (1 !== preg_match('/^-?\d+(\.\d{1,6})?$/', $unitPriceBeforeTax)) {
            throw new \InvalidArgumentException('The unit price of an invoice line is a decimal string, such as "1250.00".');
        }

        if ('' === trim($vatRate)) {
            throw new \InvalidArgumentException('An invoice line needs its VAT rate code (FR_200, exempt…).');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'label' => $this->label,
            'quantity' => $this->quantity,
            'raw_currency_unit_price' => $this->unitPriceBeforeTax,
            'vat_rate' => $this->vatRate,
            'unit' => $this->unit,
            'description' => $this->description,
            'ledger_account_id' => $this->ledgerAccountId,
        ], static fn (mixed $value): bool => null !== $value);
    }
}
