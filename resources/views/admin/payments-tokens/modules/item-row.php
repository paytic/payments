<?php declare(strict_types=1);

use Nip\Utility\EncodedHtmlString;
use Paytic\Payments\Models\Tokens\Token;

/** @var Token $item */
$payment_method = $item->getPaymentMethod();

?>
<tr>
    <td>
        <a href="<?= $item->getURL(); ?>" title="" class="form-link">
            <?= EncodedHtmlString::encode($item->getName(), false) ?>
        </a>
    </td>
    <td>
        <?php if ($payment_method) { ?>
            <a href="<?= $payment_method->getURL(); ?>" title="">
                <?= EncodedHtmlString::encode($payment_method->getName(), false) ?>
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