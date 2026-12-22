<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Http;

use Pennylane\Sdk\Exception\PennylaneException;

/**
 * Reads the fields of an answer, refusing one whose shape is not the
 * documented one rather than guessing.
 *
 * @internal
 */
final class Values
{
    /**
     * @param array<string, mixed> $data
     */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (!\is_int($value)) {
            throw PennylaneException::unreadable(200);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!\is_string($value)) {
            throw PennylaneException::unreadable(200);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function optionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return \is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function bool(array $data, string $key): bool
    {
        $value = $data[$key] ?? null;

        if (!\is_bool($value)) {
            throw PennylaneException::unreadable(200);
        }

        return $value;
    }

    /**
     * The id of a linked object (`{"id": 42, "url": "…"}`), when there is one.
     *
     * @param array<string, mixed> $data
     */
    public static function linkedId(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return \is_array($value) && \is_int($value['id'] ?? null) ? $value['id'] : null;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    public static function items(array $data): array
    {
        $items = $data['items'] ?? null;

        if (!\is_array($items) || !array_is_list($items)) {
            throw PennylaneException::unreadable(200);
        }

        $rows = [];

        foreach ($items as $item) {
            if (!\is_array($item)) {
                throw PennylaneException::unreadable(200);
            }

            /** @var array<string, mixed> $item */
            $rows[] = $item;
        }

        return $rows;
    }
}
