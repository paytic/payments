<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Controllers\Traits;

use Mockery;
use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Controllers\Traits\PurchaseControllerTrait;
use Paytic\Payments\Tests\AbstractTestCase;
use RuntimeException;

class PurchaseControllerTraitTest extends AbstractTestCase
{
    public function testIpnForUnknownPurchaseIsDenied(): void
    {
        $response = Mockery::mock(ModelResponse::class);
        $response->shouldReceive('getModel')->andReturnNull();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('denied');
        (new TestPurchaseController())->runIpn($response);
    }

    public function testConfirmForUnknownPurchaseShowsTheErrorPage(): void
    {
        $view = Mockery::mock();
        $view->shouldReceive('set')->once()->with('title', 'Error confirming payment');
        $response = Mockery::mock(ModelResponse::class);
        $response->shouldReceive('getModel')->andReturnNull();
        $response->shouldReceive('getView')->andReturn($view);

        $controller = new TestPurchaseController();
        $controller->runConfirm($response);
        self::assertTrue($controller->confirmed);
    }
}

abstract class ModelResponse extends AbstractResponse
{
    abstract public function getModel();

    abstract public function getView();
}

class TestPurchaseController
{
    use PurchaseControllerTrait;

    public bool $confirmed = false;

    public function runIpn($response): void
    {
        $this->ipnProcessResponse($response);
    }

    public function runConfirm($response): void
    {
        $this->confirmProcessResponse($response);
    }

    protected function ipnProcessResponseModel($response, $model)
    {
    }

    protected function confirmProcessResponseModel($response, $model)
    {
        $this->confirmed = true;
    }

    protected function dispatchAccessDeniedResponse()
    {
        throw new RuntimeException('denied');
    }

    protected function getModelFromRequest($key = false)
    {
    }

    protected function getModelManager()
    {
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
