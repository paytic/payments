<?php

namespace Paytic\Payments\Subscriptions\Actions\Lifecycle;

use Paytic\CommonObjects\Subscription\Status\SubscriptionStatusInterface;

/**
 * Class StartSubscription
 * @package Paytic\Payments\Subscriptions\Actions\Lifecycle
 */
class DeactivateSubscription extends AbstractAction
{
    /**
     */
    public function handle(): void
    {
        $subscription = $this->getSubject();

        $this->stopChargingWithStatus($subscription, SubscriptionStatusInterface::DEACTIVATED);
    }
}
