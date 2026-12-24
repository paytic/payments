<?php

declare(strict_types=1);

namespace Paytic\Payments\Tests\Subscriptions\Actions\Urls;

use Paytic\Payments\Subscriptions\Actions\Urls\SubscriptionUrls;
use PHPUnit\Framework\TestCase;

class SubscriptionUrlsTest extends TestCase
{
    /**
     * @dataProvider actions
     */
    public function testActionNames(string $method, string $action): void
    {
        self::assertSame($action, (new TestSubscriptionUrls())->$method());
    }

    public static function actions(): array
    {
        return [
            ['manageUrl', 'manage'],
            ['editUrl', 'edit'],
            ['cancelUrl', 'cancel'],
            ['reactivateUrl', 'reactivate'],
            ['canceledUrl', 'cancelled'],
        ];
    }
}

class TestSubscriptionUrls extends SubscriptionUrls
{
    protected function compileUrl($action, $params = [], $module = null)
    {
        return $action;
    }

    protected function sign($url): string
    {
        return $url;
    }
}
