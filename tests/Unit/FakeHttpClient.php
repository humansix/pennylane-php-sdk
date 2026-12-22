<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Tests\Unit;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Answers the queued responses in turn and keeps the requests it was sent;
 * nothing leaves the machine.
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<ResponseInterface|ClientExceptionInterface> */
    private array $answers = [];

    public readonly Psr17Factory $factory;

    public function __construct()
    {
        $this->factory = new Psr17Factory();
    }

    /**
     * @param array<string, mixed>|string $body
     * @param array<string, string>       $headers
     */
    public function answer(int $status, array|string $body = '', array $headers = []): self
    {
        $this->answers[] = new Response($status, $headers + ['Content-Type' => 'application/json'], \is_array($body) ? json_encode($body, \JSON_THROW_ON_ERROR) : $body);

        return $this;
    }

    public function fail(ClientExceptionInterface $exception): self
    {
        $this->answers[] = $exception;

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $answer = array_shift($this->answers) ?? throw new \LogicException('No answer queued for '.$request->getMethod().' '.$request->getUri());

        if ($answer instanceof ClientExceptionInterface) {
            throw $answer;
        }

        return $answer;
    }

    public function lastRequest(): RequestInterface
    {
        return $this->requests[array_key_last($this->requests) ?? throw new \LogicException('No request sent.')];
    }

    /**
     * @return array<string, mixed>
     */
    public function lastBody(): array
    {
        $body = json_decode((string) $this->lastRequest()->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body));

        /** @var array<string, mixed> $body */
        return $body;
    }

    /**
     * @return array<string, string>
     */
    public function lastQuery(): array
    {
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);

        /** @var array<string, string> $query */
        return $query;
    }
}
