<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Transactions\Actions;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Omnipay\Common\AbstractGateway;
use Omnipay\Common\Message\AbstractResponse;
use Paytic\Payments\Exception\RequestNotSupportedException;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Models\Transactions\Transaction;
use Paytic\Payments\Transactions\Actions\ChargeWithToken;
use PHPUnit\Framework\TestCase;

class ChargeWithTokenTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testStandardGatewayUsesCardReferenceWithoutCardData(): void
    {
        $gateway = Mockery::mock(AbstractGateway::class);
        $gateway->shouldReceive('supportsPurchase')->andReturnTrue();
        [$action, $purchase, $response, $request] = $this->fixtures($gateway);
        $gateway->shouldReceive('purchase')->once()->with(Mockery::on(function ($parameters) use ($purchase) {
            return $parameters['cardReference'] === 'stored-reference'
                && $parameters['amount'] === '12.34'
                && $parameters['currency'] === 'EUR'
                && $parameters['model'] === $purchase
                && !isset($parameters['card'])
                && !isset($parameters['token']);
        }))->andReturn($request);
        $purchase->shouldReceive('updateStatus')->once()->with('active');

        self::assertSame($response, $action->send());
    }

    public function testLegacyGatewayKeepsTokenRequestAndModelProcessing(): void
    {
        $gateway = Mockery::mock(LegacyTokenGateway::class);
        [$action, $purchase, $response, $request] = $this->fixtures($gateway, true);
        $gateway->shouldReceive('purchaseWithToken')->once()->with(Mockery::on(function ($parameters) {
            return $parameters['token'] === 'stored-reference' && isset($parameters['card']);
        }))->andReturn($request);
        $response->shouldReceive('processModel')->once();

        self::assertSame($response, $action->send());
    }

    public function testUnsupportedGatewayFailsBeforeReservingToken(): void
    {
        $gateway = Mockery::mock(AbstractGateway::class);
        $gateway->shouldReceive('supportsPurchase')->andReturnFalse();
        $gateway->shouldReceive('getName')->andReturn('unsupported');
        [$action] = $this->fixtures($gateway);
        $action->shouldReceive('reserveTokenForTransaction')->never();

        self::expectException(RequestNotSupportedException::class);
        $action->run();
    }

    /**
     * @dataProvider responseStates
     */
    public function testStandardResponseUpdatesStatus(bool $redirect, bool $pending, bool $cancelled, string $status): void
    {
        $gateway = Mockery::mock(AbstractGateway::class);
        $gateway->shouldReceive('supportsPurchase')->andReturnTrue();
        [$action, $purchase, $response, $request] = $this->fixtures($gateway, false, false);
        $response->shouldReceive('isRedirect')->andReturn($redirect);
        $response->shouldReceive('isPending')->andReturn($pending);
        $response->shouldReceive('isCancelled')->andReturn($cancelled);
        $gateway->shouldReceive('purchase')->andReturn($request);
        $purchase->shouldReceive('updateStatus')->once()->with($status);
        $action->send();
    }

    public static function responseStates(): array
    {
        return [
            'redirect' => [true, false, false, 'pending'],
            'pending' => [false, true, false, 'pending'],
            'cancelled' => [false, false, true, 'canceled'],
            'declined' => [false, false, false, 'error'],
        ];
    }

    private function fixtures(AbstractGateway $gateway, bool $legacy = false, bool $successful = true): array
    {
        $purchase = Mockery::mock();
        $purchase->status = 'pending';
        $purchase->shouldReceive('getPurchaseParameters')->andReturn([
            'amount' => '12.34',
            'currency' => 'EUR',
            'card' => ['email' => 'customer@example.test'],
        ]);
        $token = new Token();
        $token->token_id = 'stored-reference';
        $method = Mockery::mock();
        $method->shouldReceive('getGateway')->andReturn($gateway);
        $transaction = Mockery::mock(Transaction::class)->makePartial();
        $transaction->shouldReceive('getPurchase')->andReturn($purchase);
        $transaction->shouldReceive('getPaymentMethod')->andReturn($method);
        $transaction->shouldReceive('getToken')->andReturn($token);

        $response = Mockery::mock($legacy ? LegacyTokenResponse::class : AbstractResponse::class);
        $response->shouldReceive('isSuccessful')->andReturn($successful);
        $request = Mockery::mock();
        $request->shouldReceive('send')->andReturn($response);
        $action = Mockery::mock(TestableChargeWithToken::class, [$transaction])->makePartial();
        $action->shouldAllowMockingProtectedMethods();

        return [$action, $purchase, $response, $request];
    }
}

abstract class LegacyTokenGateway extends AbstractGateway
{
    abstract public function purchaseWithToken(array $parameters = []);
}

abstract class LegacyTokenResponse extends AbstractResponse
{
    abstract public function processModel();
}

class TestableChargeWithToken extends ChargeWithToken
{
    public function send(): AbstractResponse
    {
        return $this->sendRequest();
    }

    public function run(): AbstractResponse
    {
        return $this->execute();
    }
}
