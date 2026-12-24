<?php
/** @var PaymentMethod $item */

use Nip\Utility\EncodedHtmlString;
use Paytic\Payments\Models\Methods\PaymentMethod;

?>
<tr>
    <td>
        <a href="<?= $item->getURL(); ?>" title="" class="payments-methods-link">
            <?= EncodedHtmlString::encode($item->getName('internal'), false) ?>
        </a>
    </td>
    <td>
        <a href="<?= $item->getURL(); ?>" title="">
            <?= EncodedHtmlString::encode($item->getName(), false) ?>
        </a>
    </td>
    <td>
        <?= $item->getType()->getLabel(); ?>
    </td>
</tr>