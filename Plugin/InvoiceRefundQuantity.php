<?php
declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Plugin;

use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\CreditmemoFactory;

final class InvoiceRefundQuantity
{
    public function afterCreateByInvoice(CreditmemoFactory $subject, Creditmemo $result): Creditmemo
    {
        // On PHP 8.5 min() can retain the invoice's DECIMAL string on a tie.
        // Magento 2.4.9's strict QuantityValidator expects the documented float.
        if (PHP_VERSION_ID < 80500) {
            return $result;
        }
        foreach ($result->getAllItems() as $item) {
            $qty = $item->getQty();
            if (is_string($qty) && preg_match('/^[0-9]+(?:\.[0-9]+)?$/D', $qty) && is_finite((float) $qty)) {
                $item->setQty((float) $qty);
            }
        }
        return $result;
    }
}
