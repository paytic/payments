<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Bundle\Admin\Controllers;

use Mockery;
use Nip\Records\Collections\Collection;
use Paytic\Payments\Bundle\Admin\Controllers\MethodLinksControllerTrait;
use Paytic\Payments\Tests\AbstractTestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

class MethodLinksControllerTraitTest extends AbstractTestCase
{
    public function testMethodOfAnotherTenantCanNotBeLinked(): void
    {
        $tenant = Mockery::mock(\Nip\Records\Record::class)->makePartial();
        $tenant->id = 1;
        $tenant->shouldReceive('getManager->getMorphName')->andReturn('organizers');

        $available = new Collection();
        $available->set(7, (object) ['id' => 7]);
        $methods = $this->initUtilityModel('methods');
        $methods->shouldReceive('findByQuery')->andReturn($available);
        $methods->shouldReceive('findOne')->andReturn((object) ['id' => 8]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not found');
        (new TestMethodLinksController($tenant, new Request(['id_payment_method' => '8'])))->add();
    }
}

class TestMethodLinksController
{
    use MethodLinksControllerTrait;

    private $tenant;
    private $request;

    public function __construct($tenant, $request)
    {
        $this->tenant = $tenant;
        $this->request = $request;
    }

    protected function getPaymentTenant()
    {
        return $this->tenant;
    }

    protected function getPaymentTenantFromRequest()
    {
        return $this->tenant;
    }

    public function getRequest($autoInit = false)
    {
        return $this->request;
    }

    protected function dispatchNotFoundResponse()
    {
        throw new RuntimeException('not found');
    }

    public function getResponse($autoInit = false)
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
