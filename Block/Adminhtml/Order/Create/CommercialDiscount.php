<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Block\Adminhtml\Order\Create;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Session as AdminSession;
use Magento\Backend\Model\Session\Quote as QuoteSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;
use Magento\Tax\Model\Config as TaxConfig;
use Maxcode\CommercialDiscount\Model\AllowedScreens;
use Maxcode\CommercialDiscount\Model\CommercialDiscount as Discount;
use Maxcode\CommercialDiscount\Model\Config;
use Maxcode\CommercialDiscount\Observer\ApplyCommercialDiscount;

/**
 * Champ « Remise commerciale » sous la grille des articles, à côté du code promo (Nouvelle commande, Modifier la
 * commande, devis). Envoyé avec « Mettre à jour les articles et quantités ».
 */
class CommercialDiscount extends Template
{
    protected $_template = 'Maxcode_CommercialDiscount::order/create/commercial-discount.phtml';

    private ?string $error = null;

    public function __construct(
        Context $context,
        private readonly QuoteSession $quoteSession,
        private readonly AdminSession $adminSession,
        private readonly Discount $discount,
        private readonly Config $config,
        private readonly TaxConfig $taxConfig,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly AllowedScreens $allowedScreens,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    protected function _toHtml(): string
    {
        if (!$this->allowedScreens->isAllowed() || !$this->discount->isAvailable()) {
            return '';
        }
        $this->error = $this->adminSession->getData(ApplyCommercialDiscount::ERROR_KEY, true) ?: null;
        return parent::_toHtml();
    }

    public function getQuote(): Quote
    {
        return $this->quoteSession->getQuote();
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function isApplied(): bool
    {
        return $this->discount->hasDiscount($this->getQuote());
    }

    public function getType(): string
    {
        return (string) $this->getQuote()->getData(Discount::FIELD_TYPE) ?: Discount::TYPE_PERCENT;
    }

    public function getValue(): string
    {
        if (!$this->isApplied()) {
            return '';
        }
        $value = (float) $this->getQuote()->getData(Discount::FIELD_VALUE);
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function getLabel(): string
    {
        return (string) $this->getQuote()->getData(Discount::FIELD_LABEL);
    }

    public function getDefaultLabel(): string
    {
        return $this->config->getDefaultLabel();
    }

    /**
     * Unité du montant fixe : devise de base, HT ou TTC selon « Appliquer la remise sur les prix TTC ».
     */
    public function getAmountUnit(): string
    {
        $quote = $this->getQuote();
        $symbol = $quote->getStore()->getBaseCurrency()->getCurrencySymbol() ?: $quote->getBaseCurrencyCode();
        $tax = $this->taxConfig->discountTax($quote->getStoreId()) ? __('incl. tax') : __('excl. tax');
        return $symbol . ' ' . $tax;
    }

    public function getMaxPercent(): float
    {
        return $this->config->getMaxPercent();
    }

    /**
     * Résumé de la remise calculée : « 10 % · −110,40 € », null si non calculée.
     */
    public function getAppliedSummary(): ?string
    {
        $result = $this->getQuote()->getData(Discount::RESULT);
        if (!$this->isApplied() || !is_array($result)) {
            return null;
        }
        $quote = $this->getQuote();
        $amount = $this->priceCurrency->format(
            (float) $result['amount'],
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            $quote->getStore(),
            $quote->getQuoteCurrencyCode()
        );
        $value = $this->getValue();
        $head = $this->getType() === Discount::TYPE_PERCENT ? $value . ' %' : null;
        return ($head ? $head . ' · ' : '') . '−' . $amount;
    }

    public function isCapped(): bool
    {
        $result = $this->getQuote()->getData(Discount::RESULT);
        return is_array($result) && !empty($result['capped']);
    }
}
