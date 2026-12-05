<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Test\Unit\Model;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Maxcode\CommercialDiscount\Model\CommercialDiscount;
use Maxcode\CommercialDiscount\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CommercialDiscountTest extends TestCase
{
    private Config&MockObject $config;
    private AuthorizationInterface&MockObject $authorization;
    private Quote $quote;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->config->method('isEnabled')->willReturn(true);
        $this->authorization = $this->createMock(AuthorizationInterface::class);
        $this->authorization->method('isAllowed')->willReturn(true);
        $this->quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
    }

    public function testPercentWithCommaIsStored(): void
    {
        $this->service()->apply($this->quote, 'percent', ' 12,5 ', '  <b>Fidélité</b> ');
        self::assertSame('percent', $this->quote->getData(CommercialDiscount::FIELD_TYPE));
        self::assertSame(12.5, $this->quote->getData(CommercialDiscount::FIELD_VALUE));
        self::assertSame('Fidélité', $this->quote->getData(CommercialDiscount::FIELD_LABEL));
        self::assertTrue($this->service()->hasDiscount($this->quote));
    }

    public function testPercentAboveTheCapIsRefused(): void
    {
        $this->config->method('getMaxPercent')->willReturn(15.0);
        $this->expectException(LocalizedException::class);
        $this->service()->apply($this->quote, 'percent', '20', '');
    }

    public function testFixedAmountIsNotCappedHere(): void
    {
        $this->config->method('getMaxPercent')->willReturn(15.0);
        $this->service()->apply($this->quote, 'fixed', '500', '');
        self::assertSame(500.0, $this->quote->getData(CommercialDiscount::FIELD_VALUE));
        self::assertNull($this->quote->getData(CommercialDiscount::FIELD_LABEL));
    }

    public function testZeroIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->service()->apply($this->quote, 'percent', '0', '');
    }

    public function testUnknownTypeIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->service()->apply($this->quote, 'gift', '5', '');
    }

    public function testRoleWithoutTheRightIsRefused(): void
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(false);
        $this->expectException(LocalizedException::class);
        (new CommercialDiscount($this->config, $authorization))->apply($this->quote, 'percent', '5', '');
    }

    public function testRemoveClearsEveryField(): void
    {
        $this->service()->apply($this->quote, 'fixed', '10', 'Geste');
        $this->service()->remove($this->quote);
        self::assertFalse($this->service()->hasDiscount($this->quote));
        foreach (CommercialDiscount::FIELDS as $field) {
            self::assertNull($this->quote->getData($field));
        }
    }

    private function service(): CommercialDiscount
    {
        return new CommercialDiscount($this->config, $this->authorization);
    }
}
