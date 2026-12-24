<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Bundle\Frontend\Controllers;

use Mockery;
use Paytic\Payments\Bundle\Frontend\Controllers\PaymentMethodsControllerTrait;
use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Models\Transactions\Transaction;
use Paytic\Payments\Tests\AbstractTestCase;

class PaymentMethodsControllerTraitTest extends AbstractTestCase
{
    /**
     * @dataProvider paidStates
     */
    public function testPaidPurchaseIsRejectedBeforeSelectingMethod(string $status, bool $transactionActive): void
    {
        $purchase = Mockery::mock();
        $purchase->status = $status;
        $purchase->shouldReceive('populateFromPaymentMethod')->never();
        $purchase->shouldReceive('save')->never();

        $transaction = Mockery::mock(Transaction::class)->makePartial();
        $transaction->shouldReceive('isStatusActive')->andReturn($transactionActive);
        $repository = $this->initUtilityModel('transactions');
        $repository->shouldReceive('findForPurchase')->once()->with($purchase)->andReturn($transaction);

        $controller = new TestPaymentMethodsController();
        self::expectException(InvalidArgumentException::class);
        $controller->charge($purchase, 1);
    }

    public static function paidStates(): array
    {
        return [
            'active purchase' => ['active', false],
            'active transaction' => ['pending', true],
        ];
    }
}

class TestPaymentMethodsController
{
    use PaymentMethodsControllerTrait;

    public function charge($purchase, int $tokenId): void
    {
        $this->chargePurchaseWithToken($purchase, $tokenId);
    }

    protected function getAvailablePaymentMethods($purchase): iterable
    {
        throw new \LogicException('Payment methods must not be loaded for a paid purchase');
    }

    public function getResponse($autoInit = false)
    {
    }

    public function getRequest($autoInit = false)
    {
    }

    public function getConfig()
    {
    }

    public function getView()
    {
    }

    public function getAction()
    {
    }

    protected function redirect($url, $code = null)
    {
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
    }
}
