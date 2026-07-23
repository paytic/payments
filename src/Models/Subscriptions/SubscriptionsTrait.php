<?php

namespace Paytic\Payments\Models\Subscriptions;

use ByTIC\Models\SmartProperties\Properties\Types\Generic as GenericType;
use DateTimeImmutable;
use ByTIC\Models\SmartProperties\RecordsTraits\HasStatus\RecordsTrait;
use Exception;
use Nip\Config\Config;
use Nip\Database\Query\Update;
use Nip\Database\Result;
use Nip\Records\Collections\Collection;
use Paytic\Payments\Models\AbstractModels\HasCustomer\HasCustomerRepository;
use Paytic\Payments\Models\AbstractModels\HasDatabase\HasDatabaseConnectionTrait;
use Paytic\Payments\Models\AbstractModels\HasPaymentMethod\HasPaymentMethodRepository;
use Paytic\Payments\Models\AbstractModels\HasToken\HasTokenRepository;
use Paytic\Payments\Models\Subscriptions\Filters\FilterManager;
use Paytic\Payments\Subscriptions\ChargeMethods\Internal;
use Paytic\Payments\Subscriptions\Statuses\Pending;
use Paytic\Payments\Utility\PackageConfig;
use Paytic\Payments\Utility\PaymentsModels;

/**
 * Trait SubscriptionsTrait
 * @package Paytic\Payments\Models\Subscriptions
 *
 * @method SubscriptionTrait|Subscription getNew
 */
trait SubscriptionsTrait
{
    use HasCustomerRepository;
    use HasDatabaseConnectionTrait;
    use HasTokenRepository;
    use HasPaymentMethodRepository;
    use Behaviours\HasTransactions\HasTransactionsRepository;
    use RecordsTrait;

    /**
     * @param int $count
     * @return Collection|Subscription[]
     */
    public function findChargeDue(int $count = 10): Collection
    {
        $query = $this->paramsToQuery();
        $query->where('charge_at IS NOT NULL');
        $query->where('charge_at < NOW()');
        $query->where('(processing_locked_until IS NULL OR processing_locked_until <= NOW())');
        $query->order(['charge_at', 'ASC']);
        $query->limit($count);
        return $this->findByQuery($query);
    }

    public function acquireProcessingLock(Subscription $subscription): bool
    {
        $query = $this->newAcquireProcessingLockQuery($subscription);
        $result = $query->execute();
        return $this->resultHasRows($result);
    }

    public function releaseProcessingLock(Subscription $subscription): void
    {
        $query = $this->newUpdateQuery();
        $query->data(['processing_locked_until' => null]);
        $query->where('id = ?', $subscription->id);
        $query->limit(1);
        $query->execute();
    }

    protected function newAcquireProcessingLockQuery(Subscription $subscription): Update
    {
        $lockMinutes = PackageConfig::subscriptionProcessingLockMinutes();
        $lockMinutes = $lockMinutes > 0 ? $lockMinutes : 30;

        $processingLockedUntil = (new DateTimeImmutable())
            ->modify(sprintf('+%d minutes', $lockMinutes))
            ->format('Y-m-d H:i:s');

        $query = $this->newUpdateQuery();
        $query->data([
            'processing_locked_until' => $processingLockedUntil,
        ]);
        $query->where('id = ?', $subscription->id);
        $query->where('(processing_locked_until IS NULL OR processing_locked_until <= NOW())');
        $query->limit(1);

        return $query;
    }

    protected function resultHasRows($result): bool
    {
        if ($result instanceof Result) {
            $rows = $result->numRows();
            return is_numeric($rows) && (int) $rows > 0;
        }
        return is_numeric($result) && (int) $result > 0;
    }

    /**
     * Get all the types array
     *
     * @return GenericType[]|null
     */
    public function getChargeMethods()
    {
        return $this->getSmartPropertyItems('ChargeMethods');
    }

    /**
     * Get property of a type by name
     *
     * @param string $name Type name
     *
     * @return array
     */
    public function getChargeMethodProperty($name)
    {
        return $this->getSmartPropertyValues('ChargeMethods', $name);
    }

    protected function initRelations()
    {
        parent::initRelations();
        $this->initRelationsPayments();
    }

    protected function initRelationsPayments(): void
    {
        $this->initRelationsTransactions();
        $this->initRelationsLastTransaction();
        $this->initRelationsPaymentMethod();
        $this->initRelationsToken();
        $this->initRelationsTokens();
        $this->initRelationsCustomer();
    }


    protected function initRelationsTokens(): void
    {
        $this->hasMany('Tokens', ['class' => get_class(PaymentsModels::tokens())]);
    }

    protected function registerSmartProperties(): void
    {
        $this->registerSmartProperty('charge_method', 'ChargeMethods');
        $this->registerSmartPropertyStatus();
    }

    /**
     * @return string
     */
    public function getStatusItemsRootNamespace()
    {
        return 'Paytic\Payments\Subscriptions\Statuses\\';
    }

    /**
     * @return string
     */
    public function getStatusItemsDirectory()
    {
        return dirname(dirname(__DIR__))
            . DIRECTORY_SEPARATOR . 'Subscriptions'
            . DIRECTORY_SEPARATOR . 'Statuses';
    }

    public function getDefaultStatus(): string
    {
        return Pending::NAME;
    }

    /**
     * @return string
     */
    public function getDefaultChargeMethods()
    {
        return Internal::NAME;
    }

    /**
     * @return string
     */
    public function getChargeMethodsItemsRootNamespace()
    {
        return 'Paytic\Payments\Subscriptions\ChargeMethods\\';
    }

    /**
     * @return string
     */
    public function getChargeMethodsItemsDirectory()
    {
        return dirname(dirname(__DIR__))
            . DIRECTORY_SEPARATOR . 'Subscriptions'
            . DIRECTORY_SEPARATOR . 'ChargeMethods';
    }

    /**
     * @return mixed|Config
     * @throws Exception
     */
    protected function generateTable()
    {
        return config('payments.tables.subscriptions', Subscriptions::TABLE);
    }

    public function generatePrimaryFK(): string
    {
        return 'id_subscription';
    }

    /**
     * @return mixed|Config
     * @throws Exception
     */
    protected function generateController()
    {
        return Subscriptions::CONTROLLER;
    }

    /**
     * @return string
     */
    public function getFilterManagerClass()
    {
        return FilterManager::class;
    }
}
