<?php

namespace Paytic\Payments\Tokens\Actions;

use DateTimeImmutable;
use Paytic\Payments\Models\AbstractModels\Traits\HasAffectedRowsResultTrait;
use Paytic\Payments\Models\Tokens\Token;
use Paytic\Payments\Utility\PackageConfig;

class TokenTransactionLock
{
    use HasAffectedRowsResultTrait;

    public function __construct(protected Token $token)
    {
    }

    public static function reserve(Token $token): bool
    {
        return (new self($token))->executeReserve();
    }

    public function executeReserve(): bool
    {
        $query = $this->buildReserveQuery();
        $result = $query->execute();
        return $this->resultHasRows($result);
    }

    protected function buildReserveQuery()
    {
        $cooldownMinutes = PackageConfig::tokenTransactionCooldownMinutes();
        $cooldownMinutes = $cooldownMinutes > 0 ? $cooldownMinutes : 180;

        $nextAllowedTransactionAt = (new DateTimeImmutable())
            ->modify(sprintf('+%d minutes', $cooldownMinutes))
            ->format('Y-m-d H:i:s');

        $query = $this->token->getManager()->newUpdateQuery();
        $query->data([
            'next_allowed_transaction_at' => $nextAllowedTransactionAt,
        ]);
        $query->where('id = ?', $this->token->id);
        $query->where('(next_allowed_transaction_at IS NULL OR next_allowed_transaction_at <= NOW())');
        $query->limit(1);

        return $query;
    }
}
