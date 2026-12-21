<?php
declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Test\Unit\Plugin;

use LoyaltyEngage\LoyaltyShop\Plugin\InvoiceRefundQuantity;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Item;
use Magento\Sales\Model\Order\CreditmemoFactory;
use PHPUnit\Framework\TestCase;

final class InvoiceRefundQuantityTest extends TestCase
{
    public function testOnlyDecimalStringsAreNormalizedOnPhp85(): void
    {
        $memo = $this->createMock(Creditmemo::class);
        $items = [];
        foreach (['2.000000', '0.125000', 1.5, 1, null, '', '2 units', '1e99'] as $qty) {
            $item = $this->createMock(Item::class);
            $item->method('getQty')->willReturn($qty);
            if (PHP_VERSION_ID >= 80500 && in_array($qty, ['2.000000', '0.125000'], true)) {
                $item->expects(self::once())->method('setQty')->with(self::identicalTo((float) $qty));
            } else {
                $item->expects(self::never())->method('setQty');
            }
            $items[] = $item;
        }
        $memo->method('getAllItems')->willReturn($items);
        self::assertSame($memo, (new InvoiceRefundQuantity())->afterCreateByInvoice(
            $this->createMock(CreditmemoFactory::class),
            $memo
        ));
    }
}
