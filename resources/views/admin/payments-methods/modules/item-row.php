<?php
/** @var PaymentMethod $item */

use Paytic\Payments\Models\Methods\PaymentMethod;

?>
<tr>
    <td>
        <a href="<?= $item->getURL(); ?>" title="" class="payments-methods-link">
            <?= htmlspecialchars((string) $item->getName('internal'), ENT_QUOTES, 'UTF-8', false) ?>
        </a>
    </td>
    <td>
        <a href="<?= $item->getURL(); ?>" title="">
            <?= htmlspecialchars((string) $item->getName(), ENT_QUOTES, 'UTF-8', false) ?>
        </a>
    </td>
    <td>
        <?= $item->getType()->getLabel(); ?>
    </td>
</tr>