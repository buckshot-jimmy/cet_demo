<?php

namespace App\Tests\Services;

use App\Services\FilterBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class FilterBuilderTest extends TestCase
{
    /**
     * @covers \App\Services\FilterBuilder::buildFilter
     */
    public function testBuildsFilterFromRequestAndPropertyFilters(): void
    {
        $search = ['name' => 'Mara', 'status' => 'active'];
        $firstOrder = ['column' => 'createdAt', 'dir' => 'desc'];
        $properties = ['ownerId' => 12];
        $request = Request::create('/', 'GET', [
            'search' => $search,
            'order' => [$firstOrder, ['column' => 'name', 'dir' => 'asc']],
            'start' => '10',
            'length' => '25',
        ]);

        $result = (new FilterBuilder())->buildFilter($request, $properties);

        $this->assertSame([
            'name' => 'Mara',
            'status' => 'active',
            'sort' => $firstOrder,
            'start' => '10',
            'length' => '25',
            'propertyFilters' => $properties,
        ], $result);
    }

    /**
     * @covers \App\Services\FilterBuilder::buildFilter
     */
    public function testUsesNullForMissingOrderingAndPaginationParameters(): void
    {
        $request = Request::create('/', 'GET');
        $properties = ['ownerId' => 12];

        $this->assertSame([
            'sort' => null,
            'start' => null,
            'length' => null,
            'propertyFilters' => $properties,
        ], (new FilterBuilder())->buildFilter($request, $properties));
    }
}
