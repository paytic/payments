<?php

namespace Paytic\Payments\Subscriptions\Actions\Lifecycle;

use Bytic\Actions\Action;
use Bytic\Actions\Behaviours\HasSubject\HasSubject;
use Paytic\Payments\Utility\PaymentsEvents;

/**
 * Class StartSubscription
 * @package Paytic\Payments\Subscriptions\Actions\Lifecycle
 */
abstract class AbstractAction extends Action
{
    use HasSubject;

    protected $trigger = null;

    public function setTrigger($trigger)
    {
        $this->trigger = $trigger;
        return $this;
    }

    /**
     * @internal
     */
    protected function stopChargingWithStatus($subscription, string $status): void
    {
        $subscription->charge_attempts = 0;
        $subscription->charge_at = null;
        $subscription->setStatus($status);
        $subscription->update();
    }

    protected function triggerEvent($event, $params = [])
    {
        $params = array_merge($params, ['trigger' => $this->trigger]);
        PaymentsEvents::dispatch($event, $this->getSubject(), $params);
    }
}
