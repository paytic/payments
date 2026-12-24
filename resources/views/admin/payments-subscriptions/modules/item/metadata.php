<?php

use Nip\Utility\EncodedHtmlString;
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
            Trigger: <?= EncodedHtmlString::encode($itemMetadata->getCancellationTrigger(), false) ?>
            <br/>
            Reasons: <?= EncodedHtmlString::encode(implode(', ', $itemMetadata->getCancellationReasonsArray()), false) ?>
            <br/>
            Comment: <?= EncodedHtmlString::encode($itemMetadata->getCancellationComment(), false) ?>
        </td>
    </tr>
    </tbody>
</table>
