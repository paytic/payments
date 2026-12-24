<?php

namespace Paytic\Payments\Subscriptions\Actions;

use Bytic\Actions\ObservableAction;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Utility\PaymentsModels;
use Throwable;

/**
 *
 */
class ChargeSubscriptionsDue extends ObservableAction
{
    protected $repository;

    protected $count = 10;

    public function __construct(?Subscriptions $repository = null)
    {
        $this->repository = $repository ?? PaymentsModels::subscriptions();
    }

    /**
     * @param $count
     */
    public static function next($count = null)
    {
        $action = new self();
        $action->handle($count);
    }

    public function handle($count = null)
    {
        $this->count = $count ?? $this->count;
        $this->execute($this->count);
    }

    /**
     * @param $count
     * @return bool
     */
    protected function execute($count)
    {
        $this->info('START ' . self::class);
        $firstException = null;
        foreach ($this->repository->findChargeDue($count) as $subscription) {
            try {
                $this->chargeSubscription($subscription);
            } catch (Throwable $exception) {
                $this->error('----- SUBSCRIPTION ' . $subscription->id . ' FAILED: ' . $exception->getMessage());
                $firstException = $firstException ?? $exception;
            }
        }
        if ($firstException !== null) {
            // the rest of the batch was processed, but the failure must stay visible to the caller
            throw $firstException;
        }
        $this->info('END ' . self::class);
        return true;
    }

    private function chargeSubscription($subscription): void
    {
        $action = new ChargeSubscription($subscription);
        $action->attachAll($this->getObservers());
        $action->execute();
    }
}
