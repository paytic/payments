<?php

namespace Paytic\Payments\Controllers\Traits\PurchaseController;

use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Actions\GatewayNotifications\UpdatePaymentModelsFromResponse;
use Paytic\Payments\Gateways\Manager as GatewaysManager;
use Paytic\Payments\Gateways\Providers\AbstractGateway\Message\Traits\HasModelProcessedResponse;
use Paytic\Payments\Models\Methods\Traits\RecordTrait as MethodRecordTrait;
use Paytic\Payments\Models\Methods\Types\CreditCards;
use Paytic\Payments\Models\Purchase\IsPurchasableRepository;
use Paytic\Payments\Models\Purchase\Traits\IsPurchasableModelTrait;
use Paytic\Payments\Purchases\Events\PurchaseConfirmed;

/**
 * Trait PurchaseIpnActionsTrait
 * @package Paytic\Payments\Controllers\Traits\PurchaseController
 */
trait PurchaseIpnActionsTrait
{
    public function ipn()
    {
        $response = $this->getIpnActionResponse();
        $model = $response->getModel();
        if ($model) {
            $response->processModel();
        }
        $this->ipnProcessResponse($response);
        $response->send();
        die();
    }

    /**
     * @return AbstractResponse|HasModelProcessedResponse
     */
    protected function getIpnActionResponse()
    {
        $idGateway = (int) request()->get('paymentMethodId');
        $response = $idGateway > 0
            ? $this->getIpnResponseForPaymentMethod($idGateway)
            : GatewaysManager::detectItemFromHttpRequest(
                $this->getModelManager(),
                'serverCompletePurchase',
                $this->getRequest()
            );

        if (($response instanceof AbstractResponse) === false) {
            $this->dispatchAccessDeniedResponse();
        }

        return $response;
    }

    private function getIpnResponseForPaymentMethod(int $idPaymentMethod)
    {
        /** @var MethodRecordTrait $purchaseMethod */
        $purchaseMethod = $this->getModelManager()
            ->getRelation(IsPurchasableRepository::RELATION_PAYMENT_METHOD)
            ->getWith()
            ->findOne($idPaymentMethod);

        $type = is_object($purchaseMethod) ? $purchaseMethod->getType() : null;
        if (!$type instanceof CreditCards) {
            return null;
        }

        return $type->getGateway()
            ->serverCompletePurchase(['modelManager' => $this->getModelManager()])
            ?->send();
    }

    /**
     * @param AbstractResponse|HasModelProcessedResponse $response
     */
    protected function ipnProcessResponse($response)
    {
        /** @var IsPurchasableModelTrait $model */
        $model = $response->getModel();
        if (!is_object($model)) {
            // the gateway must not get a success answer for a purchase we can not find
            $this->dispatchAccessDeniedResponse();
            return;
        }

        PurchaseConfirmed::dispatch($model);
        UpdatePaymentModelsFromResponse::createFor($response, $model, 'IPN')->process();

        $this->ipnProcessResponseModel($response, $model);
    }

    /**
     * @param AbstractResponse|HasModelProcessedResponse $response
     * @param IsPurchasableModelTrait $model
     * @return mixed
     */
    abstract protected function ipnProcessResponseModel($response, $model);
}
