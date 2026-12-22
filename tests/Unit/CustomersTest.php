<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Tests\Unit;

use Pennylane\Sdk\Model\Address;
use Pennylane\Sdk\Model\NewCompanyCustomer;
use Pennylane\Sdk\Model\NewIndividualCustomer;
use Pennylane\Sdk\Pennylane;
use PHPUnit\Framework\TestCase;

final class CustomersTest extends TestCase
{
    public function testAPersonIsCreatedWithItsBillingAddressAndExternalReference(): void
    {
        $http = (new FakeHttpClient())->answer(201, ['id' => 42, 'name' => 'Jeanne Martin', 'external_reference' => 'contact-1']);

        $customer = (new Pennylane('token-1', $http, $http->factory, $http->factory))->customers()->createIndividual(
            new NewIndividualCustomer('Jeanne', 'Martin', new Address('1 rue de la Paix', '75002', 'Paris', 'FR'), ['jeanne@example.test'], 'contact-1'),
        );

        self::assertSame('https://app.pennylane.com/api/external/v2/individual_customers', (string) $http->lastRequest()->getUri());
        self::assertSame([
            'first_name' => 'Jeanne',
            'last_name' => 'Martin',
            'billing_address' => ['address' => '1 rue de la Paix', 'postal_code' => '75002', 'city' => 'Paris', 'country_alpha2' => 'FR'],
            'emails' => ['jeanne@example.test'],
            'external_reference' => 'contact-1',
        ], $http->lastBody());
        self::assertSame(42, $customer->id);
        self::assertSame('contact-1', $customer->externalReference);
    }

    public function testACompanyIsCreatedOnItsOwnEndpoint(): void
    {
        $http = (new FakeHttpClient())->answer(201, ['id' => 43, 'name' => 'Atelier Martin', 'external_reference' => 'contact-2']);

        (new Pennylane('token-1', $http, $http->factory, $http->factory))->customers()->createCompany(
            new NewCompanyCustomer('Atelier Martin', new Address('1 rue de la Paix', '75002', 'Paris', 'FR'), externalReference: 'contact-2'),
        );

        self::assertSame('/api/external/v2/company_customers', $http->lastRequest()->getUri()->getPath());
        self::assertSame(['name', 'billing_address', 'external_reference'], array_keys($http->lastBody()));
    }

    public function testACustomerIsFoundByItsExactExternalReference(): void
    {
        $http = (new FakeHttpClient())->answer(200, ['has_more' => false, 'next_cursor' => null, 'items' => [
            ['id' => 1, 'name' => 'Autre', 'customer_type' => 'individual', 'external_reference' => 'contact-10'],
            ['id' => 2, 'name' => 'Jeanne Martin', 'customer_type' => 'individual', 'external_reference' => 'contact-1'],
        ]]);
        $customers = (new Pennylane('token-1', $http, $http->factory, $http->factory))->customers();

        self::assertSame(2, $customers->findByExternalReference('contact-1')?->id);
        self::assertSame(['filter' => '[{"field":"external_reference","operator":"eq","value":"contact-1"}]', 'limit' => '100'], $http->lastQuery());
    }

    public function testAnAddressNeedsEveryPartAndItsCountryCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Address('1 rue de la Paix', '75002', 'Paris', 'France');
    }
}
