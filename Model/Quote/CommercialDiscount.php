<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Model\Quote;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Tax\Model\Config as TaxConfig;
use Maxcode\CommercialDiscount\Model\CommercialDiscount as Discount;
use Maxcode\CommercialDiscount\Model\Config;

/**
 * Remise commerciale saisie dans l'admin, ajoutée à la remise native de Magento.
 *
 * Aucun nouveau total : le montant est réparti sur les articles remisables (case native « Appliquer la remise »
 * cochée) au prorata de leur montant restant après les règles panier, et ajouté à leur discount_amount ; le total
 * « discount » et sa description reçoivent la même somme. Facture, avoir, PDF, e-mails et exports lisent donc la
 * remise comme celle d'un code promo, et la TVA (calculée après, sort_order 450) porte sur les prix remisés.
 * Passe après la remise sur les frais de port (400), qui réécrit la description.
 */
class CommercialDiscount extends AbstractTotal
{
    public function __construct(
        private readonly Config $config,
        private readonly TaxConfig $taxConfig,
        private readonly ResolverInterface $localeResolver
    ) {
        $this->setCode('maxcode_commercial_discount');
    }

    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, Total $total)
    {
        parent::collect($quote, $shippingAssignment, $total);
        $quote->unsetData(Discount::RESULT);

        $type = (string) $quote->getData(Discount::FIELD_TYPE);
        $value = (float) $quote->getData(Discount::FIELD_VALUE);
        if (!in_array($type, [Discount::TYPE_PERCENT, Discount::TYPE_FIXED], true) || $value <= 0
            || !$this->config->isEnabled()) {
            return $this;
        }

        $inclTax = $this->taxConfig->discountTax($quote->getStoreId());
        /** @var array<int, array{0: AbstractItem, 1: float, 2: float}> $targets article, base restante, montant restant */
        $targets = [];
        foreach ($shippingAssignment->getItems() as $item) {
            if ($item->getParentItem() || $item->getNoDiscount()) {
                continue;
            }
            if ($item->getHasChildren() && $item->isChildrenCalculated()) {
                foreach ($item->getChildren() as $child) {
                    $this->addTarget($targets, $child, $inclTax);
                }
            } else {
                $this->addTarget($targets, $item, $inclTax);
            }
        }
        $baseEligible = array_sum(array_column($targets, 1));
        if ($baseEligible <= 0) {
            return $this;
        }

        $baseWanted = $type === Discount::TYPE_PERCENT
            ? $baseEligible * min($value, 100) / 100
            : $value;
        $capped = false;
        $maxPercent = $this->config->getMaxPercent();
        if ($maxPercent > 0 && $baseWanted > $baseEligible * $maxPercent / 100 + 0.0001) {
            $baseWanted = $baseEligible * $maxPercent / 100;
            $capped = true;
        }
        $baseAmount = round(min($baseWanted, $baseEligible), 2);
        $rate = (float) $quote->getBaseToQuoteRate() ?: 1.0;
        $amount = round($baseAmount * $rate, 2);

        $baseLeft = $baseAmount;
        $left = $amount;
        $last = count($targets) - 1;
        foreach (array_values($targets) as $i => [$item, $base, $current]) {
            if ($i === $last) {
                $baseShare = $baseLeft;
                $share = $left;
            } else {
                $baseShare = round($baseAmount * $base / $baseEligible, 2);
                $share = round($amount * $base / $baseEligible, 2);
            }
            $baseShare = min($baseShare, $base);
            $share = min($share, $current);
            $baseLeft = round($baseLeft - $baseShare, 2);
            $left = round($left - $share, 2);
            $item->setBaseDiscountAmount((float) $item->getBaseDiscountAmount() + $baseShare);
            $item->setDiscountAmount((float) $item->getDiscountAmount() + $share);
        }
        $baseAmount = round($baseAmount - $baseLeft, 2);
        $amount = round($amount - $left, 2);

        $total->addTotalAmount('discount', -$amount);
        $total->addBaseTotalAmount('discount', -$baseAmount);
        $total->setSubtotalWithDiscount($total->getSubtotal() + $total->getDiscountAmount());
        $total->setBaseSubtotalWithDiscount($total->getBaseSubtotal() + $total->getBaseDiscountAmount());

        $label = $this->describe($quote, $type, $value);
        $current = trim((string) $total->getDiscountDescription());
        $description = $current === '' ? $label : $current . ', ' . $label;
        $total->setDiscountDescription($description);

        $address = $shippingAssignment->getShipping()->getAddress();
        $address->setDiscountDescription($description);
        $address->setDiscountAmount($total->getDiscountAmount());
        $address->setBaseDiscountAmount($total->getBaseDiscountAmount());
        $address->setSubtotalWithDiscount($total->getSubtotalWithDiscount());
        $address->setBaseSubtotalWithDiscount($total->getBaseSubtotalWithDiscount());

        $quote->setData(Discount::RESULT, [
            'amount' => $amount,
            'base_amount' => $baseAmount,
            'base_eligible' => $baseEligible,
            'capped' => $capped,
            'incl_tax' => $inclTax,
        ]);
        return $this;
    }

    /**
     * La ligne est affichée par le total natif « Remise », qui reçoit déjà le montant et la description.
     */
    public function fetch(Quote $quote, Total $total)
    {
        return null;
    }

    /**
     * @param array<int, array{0: AbstractItem, 1: float, 2: float}> $targets
     */
    private function addTarget(array &$targets, AbstractItem $item, bool $inclTax): void
    {
        $baseRow = (float) ($inclTax ? $item->getBaseRowTotalInclTax() : $item->getBaseRowTotal());
        $row = (float) ($inclTax ? $item->getRowTotalInclTax() : $item->getRowTotal());
        $base = round($baseRow - (float) $item->getBaseDiscountAmount(), 2);
        $current = round($row - (float) $item->getDiscountAmount(), 2);
        if ($base > 0 && $current > 0) {
            $targets[] = [$item, $base, $current];
        }
    }

    private function describe(Quote $quote, string $type, float $value): string
    {
        $label = trim((string) $quote->getData(Discount::FIELD_LABEL));
        if ($label === '') {
            $label = $this->config->getDefaultLabel();
        }
        if ($type === Discount::TYPE_PERCENT) {
            $formatter = new \NumberFormatter($this->localeResolver->getLocale(), \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);
            $label .= ' ' . $formatter->format($value) . ' %';
        }
        return $label;
    }
}
