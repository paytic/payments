<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Models\AbstractModels;

use Mockery;
use Paytic\Payments\Models\Transactions\Transaction;
use Paytic\Payments\Tests\AbstractTestCase;

class HasPurchaseParentTest extends AbstractTestCase
{
    /**
     * @dataProvider amounts
     */
    public function testAmountIsStoredInExactCents($amount, int $cents): void
    {
        $purchase = Mockery::mock();
        $purchase->id = 5;
        $purchase->shouldReceive('getPurchaseAmount')->andReturn($amount);
        $purchase->shouldReceive('getPurchaseCurrency')->andReturn('RON');

        $transaction = new Transaction();
        $transaction->populateFromPayment($purchase);

        self::assertSame($cents, $transaction->amount);
    }

    public static function amounts(): array
    {
        return [
            'float below the cent' => [19.99, 1999],
            'string' => ['1.15', 115],
            'integer' => [20, 2000],
            'missing amount' => [null, 0],
        ];
    }
}
