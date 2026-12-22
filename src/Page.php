<?php

declare(strict_types=1);

namespace Pennylane\Sdk;

/**
 * One page of a list, read with cursor-based pagination: the next page is
 * asked with `nextCursor` while `hasMore` is true.
 *
 * @template T
 */
final class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
    ) {
    }
}
