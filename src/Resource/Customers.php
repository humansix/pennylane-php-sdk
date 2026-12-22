<?php

declare(strict_types=1);

namespace Pennylane\Sdk\Resource;

use Pennylane\Sdk\Exception\PennylaneException;
use Pennylane\Sdk\Filter;
use Pennylane\Sdk\Http\Transport;
use Pennylane\Sdk\Http\Values;
use Pennylane\Sdk\Model\Customer;
use Pennylane\Sdk\Model\NewCompanyCustomer;
use Pennylane\Sdk\Model\NewIndividualCustomer;
use Pennylane\Sdk\Page;

/**
 * The customers of the company, persons and companies
 * (scopes `customers:readonly`, `customers:all`).
 */
final class Customers
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * @param list<Filter> $filters
     *
     * @return Page<Customer>
     *
     * @throws PennylaneException
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 20): Page
    {
        $data = $this->transport->send('GET', 'customers', ['filter' => Filter::encode(...$filters), 'cursor' => $cursor, 'limit' => $limit]);

        return new Page(array_map(Customer::fromArray(...), Values::items($data)), true === ($data['has_more'] ?? false), Values::optionalString($data, 'next_cursor'));
    }

    /**
     * The customer bearing exactly this external reference, if any.
     *
     * @throws PennylaneException
     */
    public function findByExternalReference(string $externalReference): ?Customer
    {
        foreach ($this->list([Filter::eq('external_reference', $externalReference)], null, 100)->items as $customer) {
            if ($customer->externalReference === $externalReference) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * @throws PennylaneException
     */
    public function get(int $id): Customer
    {
        return Customer::fromArray($this->transport->send('GET', 'customers/'.$id));
    }

    /**
     * @throws PennylaneException
     */
    public function createIndividual(NewIndividualCustomer $customer): Customer
    {
        return Customer::fromArray($this->transport->send('POST', 'individual_customers', [], $customer->toArray()));
    }

    /**
     * @throws PennylaneException
     */
    public function createCompany(NewCompanyCustomer $customer): Customer
    {
        return Customer::fromArray($this->transport->send('POST', 'company_customers', [], $customer->toArray()));
    }
}
