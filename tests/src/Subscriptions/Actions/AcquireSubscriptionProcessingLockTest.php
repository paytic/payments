<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Subscriptions\Actions;

use Mockery;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Subscriptions\Actions\AcquireSubscriptionProcessingLock;
use Paytic\Payments\Tests\AbstractTestCase;

class AcquireSubscriptionProcessingLockTest extends AbstractTestCase
{
    public function testExecuteUpdatesRowWhenAllowed(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('data')->once()->with(Mockery::on(function ($data) {
            return isset($data['processing_locked_until']) && is_string($data['processing_locked_until']);
        }))->andReturnSelf();
        $query->shouldReceive('where')->once()->with('id = ?', 10)->andReturnSelf();
        $query->shouldReceive('where')->once()->with('(processing_locked_until IS NULL OR processing_locked_until <= NOW())')->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(1)->andReturnSelf();
        $query->shouldReceive('execute')->once()->andReturn(1);

        $repository = Mockery::mock(Subscriptions::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $subscription = Mockery::mock(Subscription::class)->makePartial();
        $subscription->id = 10;
        $subscription->shouldReceive('getManager')->andReturn($repository);

        self::assertTrue(AcquireSubscriptionProcessingLock::for($subscription));
    }

    public function testExecuteReturnsFalseWhenLocked(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('data')->once()->andReturnSelf();
        $query->shouldReceive('where')->twice()->andReturnSelf();
        $query->shouldReceive('limit')->once()->andReturnSelf();
        $query->shouldReceive('execute')->once()->andReturn(0);

        $repository = Mockery::mock(Subscriptions::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $subscription = Mockery::mock(Subscription::class)->makePartial();
        $subscription->id = 5;
        $subscription->shouldReceive('getManager')->andReturn($repository);

        self::assertFalse(AcquireSubscriptionProcessingLock::for($subscription));
    }
}
