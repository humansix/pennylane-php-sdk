<?php

declare(strict_types=1);

namespace Pennylane\Sdk;

use Pennylane\Sdk\Exception\PennylaneException;
use Pennylane\Sdk\Http\Transport;
use Pennylane\Sdk\Resource\CustomerInvoices;
use Pennylane\Sdk\Resource\Customers;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Client of the Pennylane Company API v2 (pennylane.readme.io), with a
 * company API token.
 *
 * The HTTP client is the caller's, any PSR-18 one: Symfony's Psr18Client
 * is a client and both factories at once. A request is sent once, never
 * retried here. Pennylane allows 25 requests every 5 seconds per token; a
 * 429 is a PennylaneException whose retryAfter says how long to wait.
 */
final class Pennylane
{
    public const VERSION = '2.0.0';

    public const BASE_URI = 'https://app.pennylane.com/api/external/v2/';

    private readonly Transport $transport;

    public function __construct(
        #[\SensitiveParameter]
        string $token,
        ClientInterface $http,
        ?RequestFactoryInterface $requests = null,
        ?StreamFactoryInterface $streams = null,
        string $baseUri = self::BASE_URI,
    ) {
        $requests ??= $http instanceof RequestFactoryInterface ? $http : throw new \InvalidArgumentException('A PSR-17 request factory is required when the HTTP client is not one.');
        $streams ??= $http instanceof StreamFactoryInterface ? $http : throw new \InvalidArgumentException('A PSR-17 stream factory is required when the HTTP client is not one.');
        $this->transport = new Transport($token, $http, $requests, $streams, $baseUri, 'humansix-pennylane-php-sdk/'.self::VERSION);
    }

    /**
     * The token's user and company: a check that the token works.
     *
     * @return array<string, mixed>
     *
     * @throws PennylaneException
     */
    public function me(): array
    {
        return $this->transport->send('GET', 'me');
    }

    public function customers(): Customers
    {
        return new Customers($this->transport);
    }

    public function customerInvoices(): CustomerInvoices
    {
        return new CustomerInvoices($this->transport);
    }
}
