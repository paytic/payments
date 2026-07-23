<?php

namespace Paytic\Payments\Utility;

use Exception;
use Nip\Utility\Traits\SingletonTrait;
use Paytic\Payments\PaymentsServiceProvider;

/**
 *
 */
class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    use SingletonTrait;

    protected $name = PaymentsServiceProvider::NAME;

    public static function configPath(): string
    {
        return __DIR__ . '/../../config/payments.php';
    }

    /**
     * @return string|null
     * @throws Exception
     */
    public static function databaseConnection(): ?string
    {
        return (string)static::instance()->get('database.connection');
    }

    public static function shouldRunMigrations(): bool
    {
        return static::instance()->get('database.migrations', false) !== false;
    }

    public static function tokenTransactionCooldownMinutes(): int
    {
        $minutes = static::instance()->get('locking.token_transaction_cooldown_minutes');
        if (is_numeric($minutes)) {
            return (int) $minutes;
        }

        return (int) static::instance()->get('locking.token_transaction_cooldown_hours', 3) * 60;
    }

    public static function tokenTransactionCooldownHours(): int
    {
        return (int) floor(static::tokenTransactionCooldownMinutes() / 60);
    }

    public static function subscriptionProcessingLockMinutes(): int
    {
        return (int) static::instance()->get('locking.subscription_processing_lock_minutes', 1440);
    }
}
