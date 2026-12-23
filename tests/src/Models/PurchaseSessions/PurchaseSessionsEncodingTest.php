<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Models\PurchaseSessions;

use ArrayObject;
use Paytic\Payments\PurchaseSessions\Models\PurchaseSessions;
use Paytic\Payments\Tests\AbstractTestCase;

class PurchaseSessionsEncodingTest extends AbstractTestCase
{
    public function testArraysSurviveTheRoundTrip(): void
    {
        $params = ['orderId' => '12', 'nested' => ['a' => 1, 'b' => null]];

        self::assertSame($params, PurchaseSessions::decodeParams(PurchaseSessions::encodeParams($params)));
        self::assertNull(PurchaseSessions::decodeParams(null));
    }

    public function testObjectsAreNotInstantiated(): void
    {
        $decoded = PurchaseSessions::decodeParams(PurchaseSessions::encodeParams(new ArrayObject(['a'])));

        self::assertNotInstanceOf(ArrayObject::class, $decoded);
    }

    public function testCorruptedPayloadReturnsFalse(): void
    {
        self::assertFalse(PurchaseSessions::decodeParams('not a payload'));
    }
}
