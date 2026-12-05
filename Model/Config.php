<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Réglages de la remise commerciale (Magasins › Configuration › Maxcode › Remise commerciale).
 */
class Config
{
    public const XML_PATH_ENABLED = 'maxcode_commercial_discount/general/enabled';
    public const XML_PATH_LABEL = 'maxcode_commercial_discount/general/label';
    public const XML_PATH_MAX = 'maxcode_commercial_discount/general/max_percent';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Libellé par défaut, repris entre parenthèses après « Remise » dans les totaux, la facture et les e-mails.
     */
    public function getDefaultLabel(): string
    {
        $label = trim((string) $this->scopeConfig->getValue(self::XML_PATH_LABEL));
        return $label !== '' ? $label : (string) __('Commercial discount');
    }

    /**
     * Plafond en % des articles remisables, montant fixe compris ; 0 = aucune limite.
     */
    public function getMaxPercent(): float
    {
        $max = (float) str_replace(',', '.', (string) $this->scopeConfig->getValue(self::XML_PATH_MAX));
        return $max > 0 ? min($max, 100.0) : 0.0;
    }
}
