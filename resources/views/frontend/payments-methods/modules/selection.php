<?php
/** @var \Paytic\Payments\Models\Methods\PaymentMethod[] $payment_methods */
/** @var \Paytic\Payments\Models\Tokens\Token[] $payment_tokens */
$payment_methods = $payment_methods ?? $this->payment_methods;
$payment_tokens = $payment_tokens ?? $this->payment_tokens;
?>
<div class="payment-methods">
    <?php foreach ($payment_tokens as $token): ?>
        <label>
            <input type="radio" name="payment_source" value="token:<?= (int)$token->id ?>">
            <?= htmlspecialchars($token->getName(), ENT_QUOTES, 'UTF-8') ?>
        </label>
    <?php endforeach; ?>
    <?php foreach ($payment_methods as $method): ?>
        <label>
            <input type="radio" name="payment_source" value="method:<?= (int)$method->id ?>">
            <?= htmlspecialchars($method->getName(), ENT_QUOTES, 'UTF-8') ?>
        </label>
    <?php endforeach; ?>
</div>
