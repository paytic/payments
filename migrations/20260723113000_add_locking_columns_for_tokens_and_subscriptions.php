<?php

declare(strict_types=1);

use Paytic\Payments\Utility\PaymentsModels;
use Phinx\Migration\AbstractMigration;

final class AddLockingColumnsForTokensAndSubscriptions extends AbstractMigration
{
    public function change(): void
    {
        $this->addTokenLockingColumn();
        $this->addSubscriptionLockingColumn();
    }

    protected function addTokenLockingColumn(): void
    {
        $table = $this->table(PaymentsModels::tokens()->getTable());
        if (!$table->hasColumn('next_allowed_transaction_at')) {
            $table->addColumn('next_allowed_transaction_at', 'timestamp', ['null' => true]);
            $table->addIndex(['next_allowed_transaction_at']);
            $table->update();
        }
    }

    protected function addSubscriptionLockingColumn(): void
    {
        $table = $this->table(PaymentsModels::subscriptions()->getTable());
        if (!$table->hasColumn('processing_locked_until')) {
            $table->addColumn('processing_locked_until', 'timestamp', ['null' => true]);
            $table->addIndex(['processing_locked_until']);
            $table->update();
        }
    }
}
