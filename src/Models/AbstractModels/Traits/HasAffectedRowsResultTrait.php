<?php

namespace Paytic\Payments\Models\AbstractModels\Traits;

use Nip\Database\Result;

trait HasAffectedRowsResultTrait
{
    /**
     * @param mixed $result
     */
    protected function resultHasRows($result): bool
    {
        if ($result instanceof Result) {
            $rows = $result->getAdapter()->affectedRows();
            return is_numeric($rows) && (int) $rows > 0;
        }
        return is_numeric($result) && (int) $result > 0;
    }
}
