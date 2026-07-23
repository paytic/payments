<?php

namespace Paytic\Payments\Subscriptions\Actions;

use Paytic\Payments\Models\Subscriptions\Subscription;

class ReleaseSubscriptionProcessingLock
{
    public function __construct(protected Subscription $subscription)
    {
    }

    public static function for(Subscription $subscription): void
    {
        (new self($subscription))->execute();
    }

    public function execute(): void
    {
        $query = $this->subscription->getManager()->newUpdateQuery();
        $query->data(['processing_locked_until' => null]);
        $query->where('id = ?', $this->subscription->id);
        $query->limit(1);
        $query->execute();
    }
}
