<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Models\Subscriptions;

use Mockery;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Tests\AbstractTestCase;

class SubscriptionsLockingTest extends AbstractTestCase
{
    public function testAcquireProcessingLockUpdatesRowWhenAllowed(): void
    {
        $repository = Mockery::mock(Subscriptions::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $query = Mockery::mock();

        $query->shouldReceive('data')->once()->with(Mockery::on(function ($data) {
            return isset($data['processing_locked_until']) && is_string($data['processing_locked_until']);
        }))->andReturnSelf();
        $query->shouldReceive('where')->once()->with('id = ?', 10)->andReturnSelf();
        $query->shouldReceive('where')->once()->with('(processing_locked_until IS NULL OR processing_locked_until <= NOW())')->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(1)->andReturnSelf();
        $query->shouldReceive('execute')->once()->andReturn(1);

        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $subscription = new Subscription();
        $subscription->id = 10;

        self::assertTrue($repository->acquireProcessingLock($subscription));
    }

    public function testReleaseProcessingLockClearsLockField(): void
    {
        $repository = Mockery::mock(Subscriptions::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $query = Mockery::mock();

        $query->shouldReceive('data')->once()->with(['processing_locked_until' => null])->andReturnSelf();
        $query->shouldReceive('where')->once()->with('id = ?', 11)->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(1)->andReturnSelf();
        $query->shouldReceive('execute')->once();

        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $subscription = new Subscription();
        $subscription->id = 11;

        $repository->releaseProcessingLock($subscription);
        self::assertTrue(true);
    }
}
