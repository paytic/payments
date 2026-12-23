<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Views;

use Paytic\Payments\Models\Subscriptions\Subscription;
use Paytic\Payments\Models\Subscriptions\Subscriptions;
use Paytic\Payments\Tests\AbstractTestCase;
use Paytic\Payments\Utility\PaymentsAssets;

class EscapingTest extends AbstractTestCase
{
    /**
     * @dataProvider comments
     */
    public function testCancellationCommentIsEscapedOnce(string $comment, string $expected): void
    {
        $subscription = new Subscription();
        $subscription->setManager(new Subscriptions());
        $subscription->getMetadataObject()->setCancellationComment($comment);

        $html = PaymentsAssets::loadView(
            '/admin/payments-subscriptions/modules/item/metadata',
            ['item' => $subscription]
        );

        self::assertStringContainsString('Comment: ' . $expected, $html);
    }

    public static function comments(): array
    {
        return [
            'raw' => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            'already encoded by the form' => ['caf&eacute; &amp; more', 'caf&eacute; &amp; more'],
        ];
    }
}
