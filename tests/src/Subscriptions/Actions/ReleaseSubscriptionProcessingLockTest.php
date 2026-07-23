<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Subscriptions\Actions;

use Mockery;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Subscriptions\Actions\ReleaseSubscriptionProcessingLock;
use Paytic\Payments\Tests\AbstractTestCase;

class ReleaseSubscriptionProcessingLockTest extends AbstractTestCase
{
    public function testExecuteClearsLockField(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('data')->once()->with(['processing_locked_until' => null])->andReturnSelf();
        $query->shouldReceive('where')->once()->with('id = ?', 11)->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(1)->andReturnSelf();
        $query->shouldReceive('execute')->once();

        $repository = Mockery::mock(Subscriptions::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $subscription = Mockery::mock(Subscription::class)->makePartial();
        $subscription->id = 11;
        $subscription->shouldReceive('getManager')->andReturn($repository);

        ReleaseSubscriptionProcessingLock::for($subscription);
    }
}
