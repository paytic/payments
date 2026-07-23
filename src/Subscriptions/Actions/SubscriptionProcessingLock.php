<?php

namespace Paytic\Payments\Subscriptions\Actions;

use DateTimeImmutable;
use Paytic\Payments\Models\AbstractModels\Traits\HasAffectedRowsResultTrait;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Utility\PackageConfig;

class SubscriptionProcessingLock
{
    use HasAffectedRowsResultTrait;

    public function __construct(protected Subscription $subscription)
    {
    }

    public static function acquire(Subscription $subscription): bool
    {
        return (new self($subscription))->executeAcquire();
    }

    public static function release(Subscription $subscription): void
    {
        (new self($subscription))->executeRelease();
    }

    public function executeAcquire(): bool
    {
        $query = $this->buildAcquireQuery();
        $result = $query->execute();
        return $this->resultHasRows($result);
    }

    public function executeRelease(): void
    {
        $query = $this->subscription->getManager()->newUpdateQuery();
        $query->data(['processing_locked_until' => null]);
        $query->where('id = ?', $this->subscription->id);
        $query->limit(1);
        $query->execute();
    }

    protected function buildAcquireQuery()
    {
        $lockMinutes = PackageConfig::subscriptionProcessingLockMinutes();
        $lockMinutes = $lockMinutes > 0 ? $lockMinutes : 1440;

        $processingLockedUntil = (new DateTimeImmutable())
            ->modify(sprintf('+%d minutes', $lockMinutes))
            ->format('Y-m-d H:i:s');

        $query = $this->subscription->getManager()->newUpdateQuery();
        $query->data([
            'processing_locked_until' => $processingLockedUntil,
        ]);
        $query->where('id = ?', $this->subscription->id);
        $query->where('(processing_locked_until IS NULL OR processing_locked_until <= NOW())');
        $query->limit(1);

        return $query;
    }
}
