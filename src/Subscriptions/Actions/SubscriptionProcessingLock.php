<?php

namespace Paytic\Payments\Subscriptions\Actions;

use Bytic\Actions\ObservableAction;
use DateTimeImmutable;
use Paytic\CommonObjects\Subscription\SubscriptionInterface;
use Paytic\Payments\Models\AbstractModels\Traits\HasAffectedRowsResultTrait;
use Paytic\Payments\Utility\PackageConfig;

class SubscriptionProcessingLock extends ObservableAction
{
    use HasAffectedRowsResultTrait;

    protected SubscriptionInterface $subscription;

    /**
     * @param SubscriptionInterface $subscription
     */
    public function __construct(SubscriptionInterface $subscription)
    {
        $this->subscription = $subscription;
    }

    public static function acquire(SubscriptionInterface $subscription): bool
    {
        return (new self($subscription))->executeAcquire();
    }

    public static function release(SubscriptionInterface $subscription): void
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
