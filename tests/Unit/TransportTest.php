<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Tests\Unit;

use Pennylane\Sdk\Exception\PennylaneException;
use Pennylane\Sdk\Pennylane;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * What a refusal says: the status and Pennylane's code, never the body nor
 * the message, which may repeat what was sent.
 */
final class TransportTest extends TestCase
{
    public function testARefusalCarriesTheStatusAndTheCodeButNotTheMessage(): void
    {
        $http = (new FakeHttpClient())->answer(422, ['error' => 'unprocessable_entity', 'message' => 'Jeanne Martin jeanne@example.test is invalid', 'details' => ['field' => 'emails']]);

        try {
            (new Pennylane('token-1', $http, $http->factory, $http->factory))->me();
            self::fail('A 422 is refused.');
        } catch (PennylaneException $exception) {
            self::assertSame(422, $exception->status);
            self::assertSame('unprocessable_entity', $exception->errorCode);
            self::assertStringNotContainsString('Jeanne', $exception->getMessage());
            self::assertStringNotContainsString('example.test', $exception->getMessage());
            self::assertFalse($exception->isOutcomeUnknown());
        }
    }

    public function testASlowDownSaysHowLongToWait(): void
    {
        $http = (new FakeHttpClient())->answer(429, 'Rate limit exceeded. Please retry in 3 seconds.', ['retry-after' => '3']);

        try {
            (new Pennylane('token-1', $http, $http->factory, $http->factory))->me();
            self::fail('A 429 is refused.');
        } catch (PennylaneException $exception) {
            self::assertTrue($exception->isRateLimited());
            self::assertSame(3, $exception->retryAfter);
            self::assertNull($exception->errorCode);
        }
    }

    public function testPennylaneOutOfReachLeavesTheOutcomeUnknown(): void
    {
        $http = (new FakeHttpClient())->fail(new class('timeout') extends \RuntimeException implements NetworkExceptionInterface {
            public function getRequest(): RequestInterface
            {
                throw new \LogicException('Not needed.');
            }
        });

        try {
            (new Pennylane('token-1', $http, $http->factory, $http->factory))->me();
            self::fail('A network failure is refused.');
        } catch (PennylaneException $exception) {
            self::assertSame(0, $exception->status);
            self::assertTrue($exception->isOutcomeUnknown());
        }

        self::assertCount(1, $http->requests);
    }

    public function testAServerErrorOrAnUnreadableAnswerLeavesTheOutcomeUnknown(): void
    {
        $http = (new FakeHttpClient())->answer(502, '<html>Bad gateway</html>')->answer(201, '<html>');
        $pennylane = new Pennylane('token-1', $http, $http->factory, $http->factory);

        foreach ([502, 201] as $status) {
            try {
                $pennylane->me();
                self::fail('The answer is refused.');
            } catch (PennylaneException $exception) {
                self::assertSame($status, $exception->status);
                self::assertTrue($exception->isOutcomeUnknown());
            }
        }
    }

    public function testAnEmptyTokenIsRefusedBeforeAnyCall(): void
    {
        $http = new FakeHttpClient();
        $this->expectException(\InvalidArgumentException::class);

        new Pennylane(' ', $http, $http->factory, $http->factory);
    }

    public function testAnotherAddressCanBeGivenForTheApi(): void
    {
        $http = (new FakeHttpClient())->answer(200, ['user' => ['id' => 1]]);

        (new Pennylane('token-1', $http, $http->factory, $http->factory, 'https://pennylane.example.test/api/external/v2'))->me();

        self::assertSame('https://pennylane.example.test/api/external/v2/me', (string) $http->lastRequest()->getUri());
        self::assertStringStartsWith('humansix-pennylane-php-sdk/', $http->lastRequest()->getHeaderLine('User-Agent'));
    }
}
