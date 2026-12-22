<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Exception;

/**
 * Pennylane refused a request, or could not be reached.
 *
 * It carries the HTTP status (0 when Pennylane was out of reach, or its
 * answer unreadable) and Pennylane's error code, never the body of the
 * answer nor its message: they may repeat the personal data sent.
 */
final class PennylaneException extends \RuntimeException
{
    private function __construct(
        public readonly int $status,
        public readonly ?string $errorCode,
        public readonly ?int $retryAfter,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function refused(int $status, ?string $errorCode, ?int $retryAfter = null): self
    {
        return new self($status, $errorCode, $retryAfter, \sprintf('Pennylane answered %d%s.', $status, null === $errorCode ? '' : ' ('.$errorCode.')'));
    }

    public static function unreachable(\Throwable $previous): self
    {
        return new self(0, 'unreachable', null, 'Pennylane could not be reached: the request may or may not have been applied.', $previous);
    }

    public static function unreadable(int $status): self
    {
        return new self($status, 'unreadable_answer', null, \sprintf('Pennylane answered %d with a body that is not the expected JSON.', $status));
    }

    /** Pennylane asks to slow down: retryAfter says for how many seconds, when it says so. */
    public function isRateLimited(): bool
    {
        return 429 === $this->status;
    }

    /**
     * Whether the outcome of the request is unknown: Pennylane was out of
     * reach, or its answer was lost. A creation may have been applied.
     */
    public function isOutcomeUnknown(): bool
    {
        return 0 === $this->status || $this->status >= 500 || 'unreadable_answer' === $this->errorCode;
    }
}
