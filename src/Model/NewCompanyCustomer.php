<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

/**
 * A company to create as a customer (`POST /company_customers`).
 */
final class NewCompanyCustomer
{
    /**
     * @param list<string> $emails
     */
    public function __construct(
        public readonly string $name,
        public readonly Address $billingAddress,
        public readonly array $emails = [],
        public readonly ?string $externalReference = null,
        public readonly ?string $vatNumber = null,
        public readonly ?string $regNo = null,
        public readonly ?string $recipient = null,
        public readonly ?string $billingLanguage = null,
    ) {
        if ('' === trim($name)) {
            throw new \InvalidArgumentException('A company customer needs a name.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'billing_address' => $this->billingAddress->toArray(),
            'emails' => [] === $this->emails ? null : $this->emails,
            'external_reference' => $this->externalReference,
            'vat_number' => $this->vatNumber,
            'reg_no' => $this->regNo,
            'recipient' => $this->recipient,
            'billing_language' => $this->billingLanguage,
        ], static fn (mixed $value): bool => null !== $value);
    }
}
