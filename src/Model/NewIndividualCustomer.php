<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

/**
 * A person to create as a customer (`POST /individual_customers`).
 */
final class NewIndividualCustomer
{
    /**
     * @param list<string> $emails
     */
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly Address $billingAddress,
        public readonly array $emails = [],
        public readonly ?string $externalReference = null,
        public readonly ?string $billingLanguage = null,
    ) {
        if ('' === trim($firstName) || '' === trim($lastName)) {
            throw new \InvalidArgumentException('An individual customer needs a first name and a last name.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'billing_address' => $this->billingAddress->toArray(),
            'emails' => [] === $this->emails ? null : $this->emails,
            'external_reference' => $this->externalReference,
            'billing_language' => $this->billingLanguage,
        ], static fn (mixed $value): bool => null !== $value);
    }
}
