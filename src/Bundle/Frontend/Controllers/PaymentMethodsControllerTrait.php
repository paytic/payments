<?php

namespace Paytic\Payments\Bundle\Frontend\Controllers;

use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Actions\Purchases\ChargePurchaseWithToken;
use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Tokens\Actions\AvailableTokensForPurchase;
use Paytic\Payments\Utility\PaymentsModels;

trait PaymentMethodsControllerTrait
{
    use AbstractControllerTrait;

    public function paymentMethods(): void
    {
        $purchase = $this->getModelFromRequest();
        $methods = $this->getAvailablePaymentMethods($purchase);
        $methods = is_array($methods) ? $methods : iterator_to_array($methods);

        $this->payload()->with([
            'item' => $purchase,
            'payment_methods' => $methods,
            'payment_tokens' => AvailableTokensForPurchase::for($purchase, $methods),
        ]);
    }

    protected function chargePurchaseWithToken($purchase, int $tokenId): AbstractResponse
    {
        $transaction = PaymentsModels::transactions()->findForPurchase($purchase);
        if ((string)$purchase->status === 'active' || ($transaction && $transaction->isStatusActive())) {
            throw new InvalidArgumentException('Purchase has already been charged');
        }

        $methods = $this->getAvailablePaymentMethods($purchase);
        foreach (AvailableTokensForPurchase::for($purchase, $methods) as $token) {
            if ((int)$token->id === $tokenId) {
                $transaction = \Paytic\Payments\Utility\PaymentsModels::transactions()->findForPurchase($purchase);
                if ((string)$purchase->status === 'active'
                    || (is_object($transaction) && $transaction->isStatusActive())
                ) {
                    throw new InvalidArgumentException('Purchase has already been charged');
                }
                $purchase->populateFromPaymentMethod($token->getPaymentMethod());
                $purchase->save();
                return ChargePurchaseWithToken::for($purchase, $token);
            }
        }

        throw new InvalidArgumentException('Stored token is not available for this purchase');
    }

    abstract protected function getAvailablePaymentMethods($purchase): iterable;
}
