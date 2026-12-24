<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Gateways\Providers\AbstractGateway;

use Mockery;
use Paytic\Payments\Gateways\Providers\AbstractGateway\Message\Traits\HasModelRequest;
use Paytic\Payments\Tests\AbstractTestCase;

class HasModelRequestTest extends AbstractTestCase
{
    /**
     * @dataProvider requestIds
     */
    public function testOnlyScalarIdsReachTheRepository($id, ?string $method): void
    {
        $manager = Mockery::mock(UuidModelManager::class);
        $manager->shouldReceive('getPaymentsUrlPK')->andReturn('uuid');
        foreach (['findOne', 'findOneByUuid'] as $finder) {
            $manager->shouldReceive($finder)->times($finder === $method ? 1 : 0)->with($id)->andReturn('found');
        }

        $request = new TestModelRequest($id, $manager);
        self::assertSame($method ? 'found' : null, $request->find());
    }

    public static function requestIds(): array
    {
        return [
            'primary key' => ['12', 'findOne'],
            'integer key' => [12, 'findOne'],
            'other identifier' => ['12-abc', 'findOneByUuid'],
            'array from the query string' => [['12'], null],
            'missing' => [null, null],
        ];
    }

    public function testMissingParentLookupReturnsFalse(): void
    {
        $request = new TestRequestWithoutParentLookup();

        self::assertFalse($request->getModelIdFromRequest());
    }
}

abstract class UuidModelManager
{
    abstract public function getPaymentsUrlPK();

    abstract public function findOne($id);

    abstract public function findOneByUuid($uuid);
}

class TestModelRequest
{
    use HasModelRequest;

    private $id;
    private $manager;

    public function __construct($id, $manager)
    {
        $this->id = $id;
        $this->manager = $manager;
    }

    public function find()
    {
        return $this->generateModelFromRequestBody();
    }

    public function getModelIdFromRequest()
    {
        return $this->id;
    }

    protected function setParameter($key, $value)
    {
    }

    protected function getParameter($key)
    {
        return $key === 'modelManager' ? $this->manager : null;
    }
}

class TestRequestWithoutParentLookup
{
    use HasModelRequest;

    protected function setParameter($key, $value)
    {
    }

    protected function getParameter($key)
    {
    }
}
