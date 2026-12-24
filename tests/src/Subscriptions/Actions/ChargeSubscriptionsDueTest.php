<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Subscriptions\Actions;

use LogicException;
use Mockery;
use Nip\Records\Collections\Collection;
use Paytic\CommonObjects\Subscription\Exception\SubscriptionNotChargeable;
use Paytic\CommonObjects\Subscription\SubscriptionInterface;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Subscriptions\Actions\ChargeSubscriptionsDue;
use Paytic\Payments\Tests\AbstractTestCase;

class ChargeSubscriptionsDueTest extends AbstractTestCase
{
    public function testAFailingSubscriptionDoesNotStopTheBatchAndIsStillReported(): void
    {
        $broken = Mockery::mock(SubscriptionInterface::class);
        $broken->id = 1;
        $broken->shouldReceive('guardIsChargeable')->once()->andThrow(new LogicException('broken'));

        $next = Mockery::mock(SubscriptionInterface::class);
        $next->id = 2;
        $next->shouldReceive('guardIsChargeable')->once()->andThrow(new SubscriptionNotChargeable());

        $collection = new Collection();
        $collection->set(1, $broken);
        $collection->set(2, $next);
        $repository = Mockery::mock(Subscriptions::class);
        $repository->shouldReceive('findChargeDue')->with(10)->andReturn($collection);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('broken');
        (new ChargeSubscriptionsDue($repository))->handle();
    }
}
