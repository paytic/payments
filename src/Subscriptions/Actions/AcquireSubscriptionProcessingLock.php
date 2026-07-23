<?php

namespace Paytic\Payments\Subscriptions\Actions;

use DateTimeImmutable;
use Paytic\Payments\Models\AbstractModels\Traits\HasAffectedRowsResultTrait;
use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Utility\PackageConfig;

class AcquireSubscriptionProcessingLock
{
    use HasAffectedRowsResultTrait;

    public function __construct(protected Subscription $subscription)
    {
    }

    public static function for(Subscription $subscription): bool
    {
        return (new self($subscription))->execute();
    }

    public function execute(): bool
    {
        $query = $this->buildQuery();
        $result = $query->execute();
        return $this->resultHasRows($result);
    }

    protected function buildQuery()
    {
        $lockMinutes = PackageConfig::subscriptionProcessingLockMinutes();
        $lockMinutes = $lockMinutes > 0 ? $lockMinutes : 30;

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
