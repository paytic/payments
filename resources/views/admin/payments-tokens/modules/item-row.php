<?php declare(strict_types=1);

use Paytic\Payments\Models\Tokens\Token;

/** @var Token $item */
$payment_method = $item->getPaymentMethod();

?>
<tr>
    <td>
        <a href="<?= $item->getURL(); ?>" title="" class="form-link">
            <?= htmlspecialchars((string) $item->getName(), ENT_QUOTES, 'UTF-8', false) ?>
        </a>
    </td>
    <td>
        <?php if ($payment_method) { ?>
            <a href="<?= $payment_method->getURL(); ?>" title="">
                <?= htmlspecialchars((string) $payment_method->getName(), ENT_QUOTES, 'UTF-8', false) ?>
            </a>
        <?php } else { ?>
            ---
        <?php } ?>
    </td>
    <td>
        <?= $item->gateway; ?>
    </td>
    <td>
    </td>
    <td>
        <?= $item->expiration; ?>
    </td>
    <td>
        <?= $item->modified; ?>
    </td>
    <td>
        <?= $item->created; ?>
    </td>
</tr>