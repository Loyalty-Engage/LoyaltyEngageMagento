<?php

declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Model\Queue;

use LoyaltyEngage\LoyaltyShop\Service\AbstractConsumer;
use LoyaltyEngage\LoyaltyShop\Service\ApiClient;
use LoyaltyEngage\LoyaltyShop\Service\ApiException;
use LoyaltyEngage\LoyaltyShop\Model\PhysicalCartReconciler;
use LoyaltyEngage\LoyaltyShop\Helper\Data;
use LoyaltyEngage\LoyaltyShop\Logger\Logger as LoyaltyLogger;

/**
 * Consumer class to process Free Product Remove events
 */
class FreeProductRemoveConsumer extends AbstractConsumer
{
    public const TOPIC = 'loyaltyshop.free_product_remove_event';

    /**
     * API client for external requests
     *
     * @var ApiClient
     */
    protected ApiClient $apiClient;

    /**
     * Constructor
     *
     * @param Data $helper
     * @param ApiClient $apiClient
     * @param PhysicalCartReconciler $reconciler
     */
    public function __construct(
        Data $helper,
        ApiClient $apiClient,
        private PhysicalCartReconciler $reconciler
    ) {
        parent::__construct($helper);
        $this->apiClient = $apiClient;
    }

    /**
     * Process free product remove payload
     *
     * @param array $payload
     * @return void
     */
    protected function execute(array $payload): void
    {
        $storeId = (int) $payload['store_id'];
        // Basic validation
        if (empty($payload['email']) || empty($payload['sku'])) {

            $this->helper->log(
                'error',
                LoyaltyLogger::COMPONENT_QUEUE,
                LoyaltyLogger::ACTION_VALIDATION,
                'Invalid free product remove payload',
                $payload
            );
            return;
        }

        $apiUrl = rtrim((string)$this->helper->getApiUrl($storeId), '/');
        $email = (string)$payload['email'];
        $hashEmail = $this->helper->hashEmail($email);

        $endpoint = "{$apiUrl}/api/v1/loyalty/shop/{$hashEmail}/cart/remove";

        $requestPayload = [
            'sku'      => $payload['sku'],
            'quantity' => $payload['quantity'] ?? 0
        ];

        try {
            $this->apiClient->delete($endpoint, $requestPayload, $storeId);

            $this->helper->log(
                'debug',
                LoyaltyLogger::COMPONENT_QUEUE,
                LoyaltyLogger::ACTION_SUCCESS,
                sprintf('FreeProductRemove Success (SKU: %s)', $payload['sku']),
                [
                    'email' => $this->helper->logMaskedEmail($email),
                    'sku' => $payload['sku'],
                    'quantity' => $requestPayload['quantity']
                ]
            );

        } catch (\Exception $e) {
            $context = [
                'store_id' => $storeId, 'quote_id' => $payload['quote_id'] ?? null,
                'removal_id' => $payload['removal_id'] ?? null, 'sku' => $payload['sku'],
                'error' => $e->getMessage(),
            ];
            if ($e instanceof ApiException && $e->getCode() === 400
                && $this->reconciler->confirmsRemoval($storeId, $email, $payload['sku'])) {
                $this->helper->log('info', LoyaltyLogger::COMPONENT_QUEUE, LoyaltyLogger::ACTION_SUCCESS,
                    'Removal confirmed by loyalty cart after HTTP 400.', $context);
                return;
            }
            $this->helper->log(
                'error',
                LoyaltyLogger::COMPONENT_QUEUE,
                LoyaltyLogger::ACTION_ERROR,
                sprintf('FreeProductRemove Failed (SKU: %s)', $payload['sku']),
                $context
            );
            throw $e;
        }
    }
}
