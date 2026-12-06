<?php

namespace Paytic\Payments\Tokens\Actions;

use DateTimeImmutable;
use DateTimeInterface;
use Omnipay\Common\AbstractGateway;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Utility\PaymentsModels;

class AvailableTokensForPurchase
{
    /**
     * @return Token[]
     */
    public static function for($purchase, iterable $paymentMethods): array
    {
        $customer = $purchase->getPurchaseBillingRecord();
        if (!is_object($customer)) {
            return [];
        }

        $methods = [];
        foreach ($paymentMethods as $method) {
            $methods[(string)$method->id] = $method;
        }
        if ($methods === []) {
            return [];
        }

        $tokens = PaymentsModels::tokens()->findByParams([
            'where' => [
                ['customer_id = ?', $customer->id],
                ['customer_type = ?', $customer->getManager()->getMorphName()],
            ],
        ]);

        $available = [];
        foreach ($tokens as $token) {
            $method = $methods[(string)$token->id_method] ?? null;
            if ($method !== null && static::isAvailable($token, $purchase, $method)) {
                $available[] = $token;
            }
        }
        return $available;
    }

    public static function isAvailable(Token $token, $purchase, $method): bool
    {
        $customer = $purchase->getPurchaseBillingRecord();
        if (!is_object($customer)
            || (string)$token->customer_id !== (string)$customer->id
            || $token->customer_type !== $customer->getManager()->getMorphName()
            || (string)$token->id_method !== (string)$method->id
            || $token->getTokenId() === ''
        ) {
            return false;
        }

        $now = new DateTimeImmutable();
        $expiration = $token->expiration;
        if (!empty($expiration)
            && ($expiration instanceof DateTimeInterface ? $expiration : new DateTimeImmutable($expiration)) <= $now
        ) {
            return false;
        }
        $nextAllowed = $token->next_allowed_transaction_at;
        if (!empty($nextAllowed)
            && ($nextAllowed instanceof DateTimeInterface ? $nextAllowed : new DateTimeImmutable($nextAllowed)) > $now
        ) {
            return false;
        }

        $gateway = $method->getGateway();
        return $gateway instanceof AbstractGateway
            && (method_exists($gateway, 'purchaseWithToken') || $gateway->supportsPurchase());
    }
}
