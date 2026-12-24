<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Bundle\Admin\Controllers;

use Mockery;
use Paytic\Payments\Bundle\Admin\Controllers\TransactionsControllerTrait;
use Paytic\Payments\Models\Transactions\Transaction;
use Paytic\Payments\Tests\AbstractTestCase;

class TransactionsControllerTraitTest extends AbstractTestCase
{
    public function testRetryDoesNotChargeAPaidTransactionAgain(): void
    {
        $transaction = $this->transaction(true);
        $transaction->shouldReceive('getPaymentMethod')->never();

        $controller = new TestTransactionsController($transaction);
        $controller->retry();

        self::assertSame([['Transaction has already been charged', '/view', 'error']], $controller->redirects);
    }

    public function testRetryReportsAChargeThatCanNotStart(): void
    {
        $transaction = $this->transaction(false);
        $transaction->shouldReceive('getPaymentMethod')->andReturnNull();

        $controller = new TestTransactionsController($transaction);
        $controller->retry();

        self::assertCount(1, $controller->redirects);
        self::assertStringContainsString('No payment method found', $controller->redirects[0][0]);
        self::assertSame('error', $controller->redirects[0][2]);
    }

    private function transaction(bool $active)
    {
        $transaction = Mockery::mock(Transaction::class)->makePartial();
        $transaction->shouldReceive('getPurchase')->andReturn(Mockery::mock());
        $transaction->shouldReceive('isStatusActive')->andReturn($active);
        $transaction->shouldReceive('compileURL')->with('view')->andReturn('/view');

        return $transaction;
    }
}

class TestTransactionsController
{
    use TransactionsControllerTrait;

    public array $redirects = [];

    private $transaction;

    public function __construct($transaction)
    {
        $this->transaction = $transaction;
    }

    public function getModelFromRequest($key = false)
    {
        return $this->transaction;
    }

    protected function flashRedirect($message, $url, $type = 'success', $name = false)
    {
        $this->redirects[] = [$message, $url, $type];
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
}
