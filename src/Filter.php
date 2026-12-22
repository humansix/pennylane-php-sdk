<?php

declare(strict_types=1);

namespace Pennylane\Sdk;

/**
 * One condition of the `filter` parameter of a list endpoint
 * (pennylane.readme.io/docs/setting-up-filters). Which fields and
 * operators an endpoint accepts is in its reference.
 */
final class Filter
{
    /**
     * @param string|int|bool|list<string|int> $value
     */
    private function __construct(
        public readonly string $field,
        public readonly string $operator,
        public readonly string|int|bool|array $value,
    ) {
    }

    public static function eq(string $field, string|int|bool $value): self
    {
        return new self($field, 'eq', $value);
    }

    /**
     * @param list<string|int> $values
     */
    public static function in(string $field, array $values): self
    {
        return new self($field, 'in', $values);
    }

    public static function startWith(string $field, string $value): self
    {
        return new self($field, 'start_with', $value);
    }

    public static function greaterThanOrEqual(string $field, string|int $value): self
    {
        return new self($field, 'gteq', $value);
    }

    public static function lessThanOrEqual(string $field, string|int $value): self
    {
        return new self($field, 'lteq', $value);
    }

    /**
     * The value of the `filter` query parameter.
     */
    public static function encode(self ...$filters): ?string
    {
        if ([] === $filters) {
            return null;
        }

        return json_encode(array_map(static fn (self $filter): array => ['field' => $filter->field, 'operator' => $filter->operator, 'value' => $filter->value], array_values($filters)), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }
}
