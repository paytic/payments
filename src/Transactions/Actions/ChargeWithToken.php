<?php

namespace Paytic\Payments\Transactions\Actions;

use Omnipay\Common\AbstractGateway;
use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Actions\GatewayNotifications\UpdatePaymentModelsFromResponse;
use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Exception\RequestNotSupportedException;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Models\Transactions\Statuses\Active;
use Paytic\Payments\Models\Transactions\Statuses\Canceled;
use Paytic\Payments\Models\Transactions\Statuses\Error;
use Paytic\Payments\Models\Transactions\Statuses\Pending;
use Paytic\Payments\Models\Transactions\Transaction;
use Paytic\Payments\Tokens\Actions\TokenTransactionLock;

/**
 * Class ChargeWithToken
 * @package Paytic\Payments\Actions\Transactions
 */
class ChargeWithToken
{
    protected Transaction $transaction;
    protected $purchase;

    /**
     * @param Transaction $transaction
     */
    public function __construct(Transaction $transaction)
    {
        $this->transaction = $transaction;
        $this->purchase = $this->transaction->getPurchase();
    }

    /**
     * @param Transaction $transaction
     */
    public static function process($transaction)
    {
        return (new self($transaction))->execute();
    }

    protected function execute(): AbstractResponse
    {
        $this->determineGateway();
        $this->reserveTokenForTransaction();
        $response = $this->sendRequest();
        $this->processResponse($response);

        return $response;
    }

    protected function reserveTokenForTransaction(): void
    {
        /** @var Token|null $token */
        $token = $this->transaction->getToken();
        if (!$token instanceof Token) {
            throw new InvalidArgumentException("Invalid or missing token for Transaction ID: " . $this->transaction->id);
        }

        $reserved = TokenTransactionLock::reserve($token);
        if ($reserved !== true) {
            throw new InvalidArgumentException("Token is in cooldown period and cannot be charged yet for Transaction ID: " . $this->transaction->id);
        }
    }

    protected function sendRequest(): AbstractResponse
    {
        $gateway = $this->determineGateway();
        $parameters = $this->determineParameters();

        if (method_exists($gateway, 'purchaseWithToken')) {
            $request = $gateway->purchaseWithToken($parameters);
        } else {
            unset($parameters['card'], $parameters['token']);
            $parameters['cardReference'] = $this->transaction->getToken()->getTokenId();
            $request = $gateway->purchase($parameters);
        }
        /** @var AbstractResponse $response */
        $response = $request->send();
        if (method_exists($response, 'processModel')) {
            $response->processModel();
        } else {
            $this->updatePurchaseStatus($this->statusFromResponse($response));
        }

        return $response;
    }

    private function statusFromResponse(AbstractResponse $response): string
    {
        if ($response->isSuccessful()) {
            return Active::NAME;
        }
        if ($response->isCancelled()) {
            return Canceled::NAME;
        }
        if ($response->isRedirect() || $response->isPending()) {
            return Pending::NAME;
        }

        return Error::NAME;
    }

    private function updatePurchaseStatus(string $status): void
    {
        if ($status === Active::NAME) {
            $this->purchase->received = date('Y-m-d H:i:s');
        }
        if ($status === Error::NAME && (string)$this->purchase->status === Active::NAME) {
            // ignore an error received after the purchase was paid
            return;
        }
        $this->purchase->updateStatus($status);
    }

    protected function processResponse($response)
    {
        $action = UpdatePaymentModelsFromResponse::createFor($response, $this->purchase, 'TOKEN');
        $action->withTransaction($this->transaction);
        $action->process();
    }

    protected function determineGateway(): AbstractGateway
    {
        $method = $this->transaction->getPaymentMethod();
        if (!is_object($method)) {
            throw new InvalidArgumentException("No payment method found for Transaction ID:" . $this->transaction->id);
        }
        $gateway = $method->getGateway();

        if (!$gateway instanceof AbstractGateway) {
            throw new InvalidArgumentException("No gateway found for Transaction ID: " . $this->transaction->id);
        }
        if (!method_exists($gateway, 'purchaseWithToken') && !$gateway->supportsPurchase()) {
            throw RequestNotSupportedException::create('purchaseWithToken', $gateway);
        }
        return $gateway;
    }

    /**
     * @return mixed
     */
    protected function determineParameters()
    {
        $parameters = $this->purchase->getPurchaseParameters();
        $parameters['token'] = $this->transaction->getToken()->getTokenId();
        $parameters['model'] = $this->purchase;
        return $parameters;
    }
}
