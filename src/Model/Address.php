<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Model;

/**
 * A billing or delivery address, as Pennylane requires it: every part is
 * given, the country as its ISO 3166-1 alpha-2 code.
 */
final class Address
{
    public function __construct(
        public readonly string $address,
        public readonly string $postalCode,
        public readonly string $city,
        public readonly string $countryAlpha2,
    ) {
        foreach (['address' => $address, 'postal code' => $postalCode, 'city' => $city] as $part => $value) {
            if ('' === trim($value)) {
                throw new \InvalidArgumentException(\sprintf('An address needs its %s.', $part));
            }
        }

        if (1 !== preg_match('/^[A-Z]{2}$/', $countryAlpha2)) {
            throw new \InvalidArgumentException('An address needs its country as two capital letters (ISO 3166-1 alpha-2).');
        }
    }

    /**
     * @return array{address: string, postal_code: string, city: string, country_alpha2: string}
     */
    public function toArray(): array
    {
        return ['address' => $this->address, 'postal_code' => $this->postalCode, 'city' => $this->city, 'country_alpha2' => $this->countryAlpha2];
    }
}
