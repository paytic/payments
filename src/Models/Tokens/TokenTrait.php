<?php

namespace Paytic\Payments\Models\Tokens;

use ByTIC\DataObjects\Behaviors\Timestampable\TimestampableTrait;
use Paytic\Omnipay\Common\Models\TokenInterface;
use Paytic\Payments\Models\AbstractModels\HasCustomer\HasCustomerRecord;
use Paytic\Payments\Models\AbstractModels\HasGateway\HasGatewayRecordTrait;
use Paytic\Payments\Models\AbstractModels\HasPaymentMethod\HasPaymentMethodRecord;
use Paytic\Payments\Models\AbstractModels\HasPurchaseParent;

/**
 * Trait TokenTrait
 * @package Paytic\Payments\Models\Tokens
 *
 * @property int $id_method
 * @property string $gateway
 *
 * @property string $token_id
 * @property string $expiration
 * @property string $next_allowed_transaction_at
 *
 * @property string $modified
 * @property string $created
 *
 * @method TokensTrait getManager
 */
trait TokenTrait
{
    use HasPurchaseParent;
    use HasCustomerRecord;
    use HasGatewayRecordTrait;
    use HasPaymentMethodRecord;
    use TimestampableTrait;

    protected $token_id;

    /**
     * @var string
     */
    protected static $createTimestamps = ['created'];

    /**
     * @var string
     */
    protected static $updateTimestamps = ['modified'];

    public function getName(): string
    {
        return 'Token '
            . $this->getMaskedTokenId();
    }

    public function getMaskedTokenId(): string
    {
        if (strlen($this->getTokenId()) <= 8) {
            return '***';
        }
        return substr($this->token_id, 0, 4)
            . '***'
            . substr($this->token_id, -4);
    }

    public function getTokenId(): string
    {
        return (string) $this->token_id;
    }

    public function bootTokenTrait(): void
    {
        if (!$this->hasCast('next_allowed_transaction_at')) {
            $this->addCast('next_allowed_transaction_at', 'datetime');
        }
    }

    /**
     * @param TokenInterface $token
     */
    public function populateFromToken(TokenInterface $token)
    {
        $this->token_id = $token->getId();
        $this->expiration = $token->getExpirationDate();
    }

    /**
     * @return \Paytic\Omnipay\Common\Models\Token
     */
    public function getOmnipayToken(): \Paytic\Omnipay\Common\Models\Token
    {
        return new \Paytic\Omnipay\Common\Models\Token([
            'id' => $this->token_id,
            'expiration_date' => $this->expiration,
        ]);
    }
}
