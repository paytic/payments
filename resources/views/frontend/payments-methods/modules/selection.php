<?php

use Nip\Utility\EncodedHtmlString;

/** @var \Paytic\Payments\Models\Methods\PaymentMethod[] $payment_methods */
/** @var \Paytic\Payments\Models\Tokens\Token[] $payment_tokens */
$payment_methods = $payment_methods ?? $this->payment_methods;
$payment_tokens = $payment_tokens ?? $this->payment_tokens;
?>
<div class="payment-methods">
    <?php foreach ($payment_tokens as $token): ?>
        <label>
            <input type="radio" name="payment_source" value="token:<?= (int)$token->id ?>">
            <?= EncodedHtmlString::encode($token->getName()) ?>
        </label>
    <?php endforeach; ?>
    <?php foreach ($payment_methods as $method): ?>
        <label>
            <input type="radio" name="payment_source" value="method:<?= (int)$method->id ?>">
            <?= EncodedHtmlString::encode($method->getName()) ?>
        </label>
    <?php endforeach; ?>
</div>
