<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Gateways\Providers\AbstractGateway;

use Paytic\Payments\Exception\InvalidArgumentException;
use Paytic\Payments\Gateways\Manager;
use Paytic\Payments\Gateways\Providers\AbstractGateway\Traits\MagicMessagesTrait;
use Paytic\Payments\Tests\AbstractTestCase;

class MagicMessagesTraitTest extends AbstractTestCase
{
    public function testMagicRequestReceivesItsParameters(): void
    {
        $gateway = new class {
            use MagicMessagesTrait;

            protected function createNamespacedRequest($class, array $parameters)
            {
                return [$class, $parameters];
            }
        };

        self::assertSame(
            ['ServerCompletePurchaseRequest', ['modelManager' => 'x']],
            $gateway->serverCompletePurchase(['modelManager' => 'x'])
        );
        self::assertSame(['PurchaseRequest', []], $gateway->purchase());
    }

    public function testUnknownGatewayNameThrowsAPackageException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Manager::gateway('does-not-exist');
    }
}
