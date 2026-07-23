<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Utility;

use Paytic\Payments\Tests\AbstractTest;
use Paytic\Payments\Utility\ExecutionLock;

class ExecutionLockTest extends AbstractTest
{
    public function testAcquireAndRelease(): void
    {
        $first = ExecutionLock::make('execution-lock-test');
        $second = ExecutionLock::make('execution-lock-test');

        self::assertTrue($first->acquire());
        self::assertFalse($second->acquire());

        $first->release();
        self::assertTrue($second->acquire());
        $second->release();
    }
}
