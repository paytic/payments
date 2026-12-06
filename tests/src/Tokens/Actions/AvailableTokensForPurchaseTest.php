<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Tokens\Actions;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Omnipay\Common\AbstractGateway;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Tokens\Actions\AvailableTokensForPurchase;
use PHPUnit\Framework\TestCase;

class AvailableTokensForPurchaseTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testShortTokenDoesNotExposeItsReference(): void
    {
        $token = new Token();
        $token->token_id = 'short-id';
        self::assertSame('Token ***', $token->getName());
    }

    public function testAvailableTokenBelongsToCustomerAndMethod(): void
    {
        [$token, $purchase, $method] = $this->fixtures();
        self::assertTrue(AvailableTokensForPurchase::isAvailable($token, $purchase, $method));
    }

    /**
     * @dataProvider unavailableTokens
     */
    public function testUnavailableTokensAreRejected(string $field, $value): void
    {
        [$token, $purchase, $method] = $this->fixtures();
        $token->{$field} = $value;
        self::assertFalse(AvailableTokensForPurchase::isAvailable($token, $purchase, $method));
    }

    public static function unavailableTokens(): array
    {
        return [
            'other customer' => ['customer_id', 2],
            'other customer type' => ['customer_type', 'other-customers'],
            'other method' => ['id_method', 2],
            'expired' => ['expiration', '2000-01-01 00:00:00'],
            'cooldown' => ['next_allowed_transaction_at', '2999-01-01 00:00:00'],
            'empty reference' => ['token_id', ''],
        ];
    }

    public function testMissingCustomerHasNoSavedTokens(): void
    {
        $purchase = Mockery::mock();
        $purchase->shouldReceive('getPurchaseBillingRecord')->andReturnNull();
        self::assertSame([], AvailableTokensForPurchase::for($purchase, []));
    }

    public function testUnavailableGatewayIsRejected(): void
    {
        [$token, $purchase, $method] = $this->fixtures(false);
        self::assertFalse(AvailableTokensForPurchase::isAvailable($token, $purchase, $method));
    }

    private function fixtures(bool $supportsPurchase = true): array
    {
        $manager = Mockery::mock();
        $manager->shouldReceive('getMorphName')->andReturn('customers');
        $customer = Mockery::mock();
        $customer->id = 1;
        $customer->shouldReceive('getManager')->andReturn($manager);
        $purchase = Mockery::mock();
        $purchase->shouldReceive('getPurchaseBillingRecord')->andReturn($customer);
        $gateway = Mockery::mock(AbstractGateway::class);
        $gateway->shouldReceive('supportsPurchase')->andReturn($supportsPurchase);
        $method = Mockery::mock();
        $method->id = 1;
        $method->shouldReceive('getGateway')->andReturn($gateway);

        $token = new Token();
        $token->id_method = 1;
        $token->customer_id = 1;
        $token->customer_type = 'customers';
        $token->token_id = 'stored-card-reference';

        return [$token, $purchase, $method];
    }
}
