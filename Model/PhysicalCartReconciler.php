<?php
declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Model;

use LoyaltyEngage\LoyaltyShop\Helper\Data;
use LoyaltyEngage\LoyaltyShop\Service\ApiClient;
use Magento\Framework\App\ResourceConnection;
use Magento\Quote\Model\Quote;

class PhysicalCartReconciler
{
    public function __construct(private ResourceConnection $resource, private ApiClient $api, private Data $helper)
    {
    }

    public function confirmsRemoval(int $storeId, string $email, string $sku): bool
    {
        if ($storeId <= 0 || trim($email) === '' || trim($sku) === '') {
            return false;
        }
        $url = rtrim((string) $this->helper->getApiUrl($storeId), '/') . '/api/v1/loyalty/shop/'
            . rawurlencode($this->helper->hashEmail($email)) . '/cart';
        try {
            $cart = $this->api->readCart($url, $storeId);
        } catch (\Exception $e) {
            // Preserve the original DELETE refusal. A failed GET must never schedule a second DELETE.
            return false;
        }
        if (!is_int($cart['reservedCoins'] ?? null) || $cart['reservedCoins'] < 0
            || !is_int($cart['availableCoins'] ?? null)
            || !is_array($cart['products'] ?? null) || !array_is_list($cart['products'])) {
            return false;
        }
        $reserved = 0;
        foreach ($cart['products'] as $product) {
            if (!is_string($product['sku'] ?? null) || trim($product['sku']) === ''
                || !is_int($product['quantity'] ?? null) || $product['quantity'] < 1
                || !is_int($product['coinPrice'] ?? null) || $product['coinPrice'] < 0
                || strcasecmp(trim($product['sku']), trim($sku)) === 0) {
                return false;
            }
            $reserved += $product['quantity'] * $product['coinPrice'];
        }
        return $reserved === $cart['reservedCoins'];
    }

    /** Recover old 400s on customer retry, without replaying a possibly stale removal. */
    public function recoverRemoval(Quote $quote, string $sku, int $id): bool
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName(EventOutbox::TABLE);
        $storeId = (int) $quote->getStoreId();
        $where = [
            'entity_id = ?' => $id,
            'store_id = ?' => $storeId,
            'topic = ?' => Queue\FreeProductRemoveConsumer::TOPIC,
            'status = ?' => 'failed',
            'aggregate_key = ?' => hash('sha256', $storeId . ':' . $quote->getId() . ':' . $sku),
        ];
        $select = $db->select()->from($table, ['payload', 'last_error']);
        foreach ($where as $condition => $value) {
            $select->where($condition, $value);
        }
        $row = $db->fetchRow($select);
        if (!$row || !preg_match('/^Loyalty Engage (?:returned HTTP 400(?:: [A-Z0-9_]+)?|rejected the request: [A-Z0-9_]+)$/D', (string) $row['last_error'])) {
            return false;
        }
        $payload = json_decode($row['payload'], true);
        $email = (string) $quote->getCustomerEmail();
        if ((int) ($payload['store_id'] ?? 0) !== $storeId
            || (int) ($payload['quote_id'] ?? 0) !== (int) $quote->getId()
            || ($payload['sku'] ?? null) !== $sku || ($payload['email'] ?? null) !== $email
            || !$this->confirmsRemoval($storeId, $email, $sku)) {
            return false;
        }
        $where['last_error = ?'] = $row['last_error'];
        return $db->update($table, [
            'status' => 'sent', 'sent_at' => gmdate('Y-m-d H:i:s'), 'last_error' => null,
        ], $where) === 1;
    }

    public function confirm(Quote $quote, string $sku, string $key): ?array
    {
        if (!$quote->getIsActive() || $this->hasConflict($quote, $sku, $key)) {
            return null;
        }
        $storeId = (int) $quote->getStoreId();
        $url = rtrim((string) $this->helper->getApiUrl($storeId), '/') . '/api/v1/loyalty/shop/'
            . rawurlencode($this->helper->hashEmail($quote->getCustomerEmail())) . '/cart';
        $this->api->setIdempotencyKey(null);
        $cart = $this->api->get($url, [], $storeId);
        if (!isset($cart['products']) || !is_array($cart['products']) || !array_is_list($cart['products'])) {
            return null;
        }
        $matches = [];
        foreach ($cart['products'] as $product) {
            if (!is_array($product) || !isset($product['sku']) || !is_string($product['sku'])) {
                return null;
            }
            if ($product['sku'] === $sku) {
                $matches[] = $product;
            }
        }
        if (count($matches) !== 1 || !is_numeric($matches[0]['quantity'] ?? null)
            || (float) $matches[0]['quantity'] !== 1.0 || !is_numeric($matches[0]['coinPrice'] ?? null)
            || !is_finite((float) $matches[0]['coinPrice']) || (float) $matches[0]['coinPrice'] < 1) {
            // Missing/ambiguous items do not prove that the earlier mutation was refused.
            return null;
        }
        return ['reconciled_from' => 'loyalty_cart', 'product' => $matches[0]];
    }

    private function hasConflict(Quote $quote, string $sku, string $key): bool
    {
        $db = $this->resource->getConnection();
        $conflicts = $db->select()
            ->from(['m' => $this->resource->getTableName('loyaltyshop_mutation')], ['operation_key'])
            ->joinLeft(['q' => $this->resource->getTableName('quote')], 'q.entity_id = m.quote_id', [])
            ->where('m.customer_id = ?', (int) $quote->getCustomerId())
            ->where('m.operation = ?', 'product')->where('m.sku = ?', $sku)->where('m.operation_key <> ?', $key)
            ->where("m.status IN ('started', 'uncertain', 'received', 'manual') OR (m.status = 'applied' AND q.is_active = 1)")
            ->limit(1);
        if ($db->fetchOne($conflicts)) {
            $this->retireCompletedCycles($quote, $sku);
            if ($db->fetchOne($conflicts)) {
                return true;
            }
        }
        $otherCart = $db->fetchOne($db->select()
            ->from(['q' => $this->resource->getTableName('quote')], ['entity_id'])
            ->joinInner(['i' => $this->resource->getTableName('quote_item')], 'i.quote_id = q.entity_id', [])
            ->where('q.customer_email = ?', $quote->getCustomerEmail())->where('q.is_active = ?', 1)
            ->where('q.entity_id <> ?', (int) $quote->getId())->where('i.sku = ?', $sku)
            ->where('i.loyalty_locked_qty = ?', 1)->limit(1));
        if ($otherCart) {
            return true;
        }
        // Do not attach a reservation that a pending removal or purchase can consume.
        return (bool) $db->fetchOne($db->select()
            ->from($this->resource->getTableName(EventOutbox::TABLE), ['entity_id'])
            ->where('topic IN (?)', ['loyaltyshop.free_product_remove_event', 'loyaltyshop.free_product_purchase_event'])
            ->where('status IN (?)', ['pending', 'failed'])
            ->where("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.email')) = ?", $quote->getCustomerEmail())
            ->limit(1));
    }

    private function retireCompletedCycles(Quote $quote, string $sku): void
    {
        $db = $this->resource->getConnection();
        $storeId = (int) $quote->getStoreId();
        $quoteId = (int) $quote->getId();
        $rows = $db->fetchAll($db->select()
            ->from($this->resource->getTableName(EventOutbox::TABLE), ['entity_id', 'status', 'payload'])
            ->where('aggregate_key = ?', hash('sha256', $storeId . ':' . $quoteId . ':' . $sku))
            ->where('topic = ?', 'loyaltyshop.free_product_remove_event')
            ->order('entity_id DESC')->limit(1001));
        $keys = [];
        foreach ($rows as $index => $row) {
            // The oldest row in a full batch has an unknown predecessor: never guess its cycle.
            if ($row['status'] !== 'sent' || ($index === 1000)) {
                continue;
            }
            $payload = json_decode($row['payload'], true);
            if (!is_array($payload) || (int) ($payload['store_id'] ?? 0) !== $storeId
                || (int) ($payload['quote_id'] ?? 0) !== $quoteId || ($payload['sku'] ?? null) !== $sku
                || ($payload['email'] ?? null) !== $quote->getCustomerEmail()
                || (float) ($payload['quantity'] ?? 0) !== 1.0) {
                continue;
            }
            $previousRemoval = (int) ($rows[$index + 1]['entity_id'] ?? 0);
            $keys[] = hash('sha256', $storeId . ':' . $quoteId . ':product:' . $sku . ':' . $previousRemoval);
        }
        if ($keys) {
            // Only confirmed, locally applied reservations with an exact sent removal are terminal.
            // Unknown/received/manual attempts and other carts or tenants must remain protected.
            $db->update($this->resource->getTableName('loyaltyshop_mutation'), ['status' => 'released'], [
                'operation_key IN (?)' => $keys, 'status = ?' => 'applied', 'store_id = ?' => $storeId,
                'quote_id = ?' => $quoteId, 'customer_id = ?' => (int) $quote->getCustomerId(),
                'operation = ?' => 'product', 'sku = ?' => $sku,
            ]);
        }
    }
}
