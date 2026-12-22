<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Http;

use Pennylane\Sdk\Exception\PennylaneException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends one request to the Company API v2 and reads its JSON answer.
 * Never sends a request twice: a retry is the caller's decision.
 *
 * @internal
 */
final class Transport
{
    private readonly string $baseUri;

    public function __construct(
        #[\SensitiveParameter]
        private readonly string $token,
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
        string $baseUri,
        private readonly string $userAgent,
    ) {
        if ('' === trim($token)) {
            throw new \InvalidArgumentException('A Pennylane API token is required.');
        }

        $this->baseUri = rtrim($baseUri, '/');
    }

    /**
     * @param array<string, scalar|null> $query
     * @param array<string, mixed>|null  $body
     *
     * @return array<string, mixed>
     *
     * @throws PennylaneException
     */
    public function send(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $query = array_filter($query, static fn (mixed $value): bool => null !== $value);
        $uri = $this->baseUri.'/'.ltrim($path, '/').([] === $query ? '' : '?'.http_build_query($query, '', '&', \PHP_QUERY_RFC3986));
        $request = $this->requests->createRequest($method, $uri)
            ->withHeader('Authorization', 'Bearer '.$this->token)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->userAgent);

        if (null !== $body) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streams->createStream(json_encode($body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)));
        }

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw PennylaneException::unreachable($exception);
        }

        $status = $response->getStatusCode();
        $content = (string) $response->getBody();

        if ($status >= 300) {
            $retryAfter = $response->getHeaderLine('retry-after');

            throw PennylaneException::refused($status, self::errorCode($content), ctype_digit($retryAfter) ? (int) $retryAfter : null);
        }

        if ('' === trim($content)) {
            return [];
        }

        try {
            $decoded = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw PennylaneException::unreadable($status);
        }

        if (!\is_array($decoded) || ([] !== $decoded && array_is_list($decoded))) {
            throw PennylaneException::unreadable($status);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** Pennylane's error code (`unprocessable_entity`…), never its message. */
    private static function errorCode(string $content): ?string
    {
        try {
            $decoded = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        $code = \is_array($decoded) ? ($decoded['error'] ?? null) : null;

        return \is_string($code) && 1 === preg_match('/^[a-z0-9_.\-]{1,64}$/i', $code) ? $code : null;
    }
}
