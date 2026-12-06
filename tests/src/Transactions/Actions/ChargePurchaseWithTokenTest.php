<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Transactions\Actions;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Paytic\Payments\Actions\Purchases\ChargePurchaseWithToken;
use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Models\Tokens\Token;
use PHPUnit\Framework\TestCase;

class ChargePurchaseWithTokenTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testMissingPaymentMethodFailsBeforeCreatingTransaction(): void
    {
        $purchase = Mockery::mock();
        $purchase->shouldReceive('getPaymentMethod')->once()->andReturnNull();

        self::expectException(InvalidArgumentException::class);
        ChargePurchaseWithToken::for($purchase, new Token());
    }

    public function testOtherCustomerTokenFailsBeforeCreatingTransaction(): void
    {
        $method = Mockery::mock();
        $customer = Mockery::mock();
        $customer->id = 1;
        $purchase = Mockery::mock();
        $purchase->shouldReceive('getPaymentMethod')->once()->andReturn($method);
        $purchase->shouldReceive('getPurchaseBillingRecord')->once()->andReturn($customer);
        $token = new Token();
        $token->customer_id = 2;

        self::expectException(InvalidArgumentException::class);
        ChargePurchaseWithToken::for($purchase, $token);
    }
}
