<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Tokens\Actions;

use Mockery;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Models\Tokens\Tokens;
use Paytic\Payments\Tokens\Actions\TokenTransactionLock;
use Paytic\Payments\Tests\AbstractTestCase;

class TokenTransactionLockTest extends AbstractTestCase
{
    public function testReserveUpdatesRowWhenAllowed(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('data')->once()->with(Mockery::on(function ($data) {
            return isset($data['next_allowed_transaction_at']) && is_string($data['next_allowed_transaction_at']);
        }))->andReturnSelf();
        $query->shouldReceive('where')->once()->with('id = ?', 99)->andReturnSelf();
        $query->shouldReceive('where')->once()->with('(next_allowed_transaction_at IS NULL OR next_allowed_transaction_at <= NOW())')->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(1)->andReturnSelf();
        $query->shouldReceive('execute')->once()->andReturn(1);

        $repository = Mockery::mock(Tokens::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $token = Mockery::mock(Token::class)->makePartial();
        $token->id = 99;
        $token->shouldReceive('getManager')->andReturn($repository);

        self::assertTrue(TokenTransactionLock::reserve($token));
    }

    public function testReserveReturnsFalseWhenInCooldown(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('data')->once()->andReturnSelf();
        $query->shouldReceive('where')->twice()->andReturnSelf();
        $query->shouldReceive('limit')->once()->andReturnSelf();
        $query->shouldReceive('execute')->once()->andReturn(0);

        $repository = Mockery::mock(Tokens::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $repository->shouldReceive('newUpdateQuery')->once()->andReturn($query);

        $token = Mockery::mock(Token::class)->makePartial();
        $token->id = 50;
        $token->shouldReceive('getManager')->andReturn($repository);

        self::assertFalse(TokenTransactionLock::reserve($token));
    }
}
