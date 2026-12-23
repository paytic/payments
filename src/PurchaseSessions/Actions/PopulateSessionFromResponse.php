<?php

namespace Paytic\Payments\PurchaseSessions\Actions;

use Bytic\Actions\Action;
use Paytic\Payments\Utility\PaymentsModels;

/**
 *
 */
class PopulateSessionFromResponse extends Action
{
    private const RESPONSE_FIELDS = [
        'isSuccessful' => 'isSuccessful',
        'transactionReference' => 'getTransactionReference',
        'transactionId' => 'getTransactionId',
        'code' => 'getCode',
        'message' => 'getMessage',
        'notify' => 'getSessionDebug',
    ];

    protected $sessionRepository;

    protected $session;

    protected $response;

    public function __construct()
    {
        $this->sessionRepository = PaymentsModels::sessions();
    }

    public static function forResponse($session, $response): static
    {
        $action = new static();
        $action->session = $session;
        $action->response = $response;

        return $action;
    }

    public function handle()
    {
        $this->populate();
    }

    protected function populate()
    {
        $data = [];
        foreach (self::RESPONSE_FIELDS as $field => $method) {
            if (method_exists($this->response, $method)) {
                $data[$field] = $this->response->{$method}();
            }
        }
        $this->session->debug = $this->encodeParams($data);
    }

    protected function encodeParams($params)
    {
        return $this->sessionRepository::encodeParams($params);
    }
}

