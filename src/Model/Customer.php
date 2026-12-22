<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

use Pennylane\Sdk\Http\Values;

/**
 * A customer of the company, a person or a company.
 */
final class Customer
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $customerType,
        public readonly ?string $externalReference,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Values::int($data, 'id'),
            Values::optionalString($data, 'name') ?? '',
            Values::optionalString($data, 'customer_type'),
            Values::optionalString($data, 'external_reference'),
        );
    }
}
