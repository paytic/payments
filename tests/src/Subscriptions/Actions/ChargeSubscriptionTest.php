<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Subscriptions\Actions;

use Mockery;
use Nip\Records\Record;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Subscriptions\Actions\ChargeSubscription;
use Paytic\Payments\Tests\AbstractTestCase;

class ChargeSubscriptionTest extends AbstractTestCase
{
    public function testTokenWithinLockIntervalReturnsTrueWhenRecentActiveTransactionExists(): void
    {
        $repository = $this->initUtilityModel('transactions');
        $repository->shouldReceive('findOneByParams')
            ->once()
            ->with(Mockery::on(function (array $params): bool {
                $where = $params['where'] ?? [];
                $dateConditionValid = isset($where[2])
                    && $where[2][0] === 'created > ?'
                    && is_string($where[2][1])
                    && strtotime($where[2][1]) !== false;

                return isset($where[0], $where[1], $where[2])
                    && $where[0][0] === 'id_token = ?'
                    && $where[0][1] === 10
                    && $where[1][0] === 'status = ?'
                    && $where[1][1] === 'active'
                    && $dateConditionValid;
            }))
            ->andReturn(Mockery::mock(Record::class));

        $subscription = new Subscription();
        $subscription->id_token = 10;

        $action = new class($subscription) extends ChargeSubscription {
            public function tokenWithinLockIntervalPublic(): bool
            {
                return $this->tokenWithinLockInterval();
            }
        };

        self::assertTrue($action->tokenWithinLockIntervalPublic());
    }

    public function testTokenWithinLockIntervalReturnsFalseWithoutToken(): void
    {
        $repository = $this->initUtilityModel('transactions');
        $repository->shouldNotReceive('findOneByParams');

        $subscription = new Subscription();
        $subscription->id_token = 0;

        $action = new class($subscription) extends ChargeSubscription {
            public function tokenWithinLockIntervalPublic(): bool
            {
                return $this->tokenWithinLockInterval();
            }
        };

        self::assertFalse($action->tokenWithinLockIntervalPublic());
    }
}
