<?php

namespace Paytic\Payments\Actions\Purchases;

use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Tokens\Actions\AvailableTokensForPurchase;
use Paytic\Payments\Transactions\Actions\ChargeWithToken;
use Paytic\Payments\Transactions\SourceTypes\TokenCard;
use Paytic\Payments\Utility\PaymentsModels;

class ChargePurchaseWithToken
{
    public static function for($purchase, Token $token): AbstractResponse
    {
        $method = $purchase->getPaymentMethod();
        if (!is_object($method) || !AvailableTokensForPurchase::isAvailable($token, $purchase, $method)) {
            throw new InvalidArgumentException('Stored token is not available for this purchase');
        }

        $transaction = PaymentsModels::transactions()->findOrCreateForPurchase($purchase);
        if ($transaction->isStatusActive()) {
            throw new InvalidArgumentException('Purchase has already been charged');
        }

        $transaction->populateFromPaymentMethod($method);
        $transaction->populateFromGateway($method->getGateway());
        $transaction->populateFromToken($token);
        $transaction->setSourceType(TokenCard::NAME);
        $transaction->update();

        return ChargeWithToken::process($transaction);
    }
}
