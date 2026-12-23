<?php

use Paytic\Payments\Models\Subscriptions\Subscription;

/** @var Subscription $item */
$item = $item ?? $this->subscription;
$itemMetadata = $item->getMetadataObject();
?>
<table class="table table-striped">
    <tbody>
    <tr>
        <td>
            Cancellation
        </td>
        <td>
            Trigger: <?= htmlspecialchars((string) $itemMetadata->getCancellationTrigger(), ENT_QUOTES, 'UTF-8', false) ?>
            <br/>
            Reasons: <?= htmlspecialchars((string) implode(', ', $itemMetadata->getCancellationReasonsArray()), ENT_QUOTES, 'UTF-8', false) ?>
            <br/>
            Comment: <?= htmlspecialchars((string) $itemMetadata->getCancellationComment(), ENT_QUOTES, 'UTF-8', false) ?>
        </td>
    </tr>
    </tbody>
</table>
