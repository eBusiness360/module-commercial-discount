<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Model;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

/**
 * Remise commerciale de l'admin : réservée au droit dédié, enregistrée sur le panier admin (jamais vu
 * du client, aucun code), reprise sur la commande puis à la modification de la commande.
 */
class CommercialDiscount
{
    public const ACL_RESOURCE = 'Maxcode_CommercialDiscount::apply';
    public const FIELD_TYPE = 'maxcode_discount_type';
    public const FIELD_VALUE = 'maxcode_discount_value';
    public const FIELD_LABEL = 'maxcode_discount_label';
    public const FIELDS = [self::FIELD_TYPE, self::FIELD_VALUE, self::FIELD_LABEL];
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';
    /** Résultat du dernier calcul (non enregistré) : amount, base_amount, base_eligible, capped, incl_tax. */
    public const RESULT = 'maxcode_discount_result';
    public const LABEL_MAX_LENGTH = 100;

    public function __construct(
        private readonly Config $config,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->config->isEnabled() && $this->authorization->isAllowed(self::ACL_RESOURCE);
    }

    /**
     * @throws LocalizedException valeur refusée (le panier n'est pas modifié)
     */
    public function apply(Quote $quote, string $type, string $rawValue, string $label): void
    {
        if (!$this->isAvailable()) {
            throw new LocalizedException(__('You are not allowed to give a commercial discount.'));
        }
        if (!in_array($type, [self::TYPE_PERCENT, self::TYPE_FIXED], true)) {
            throw new LocalizedException(__('Choose a percentage or an amount.'));
        }
        $value = (float) str_replace([' ', ','], ['', '.'], trim($rawValue));
        if ($value <= 0) {
            throw new LocalizedException(__('Enter a discount greater than 0.'));
        }
        $max = $this->config->getMaxPercent();
        if ($type === self::TYPE_PERCENT && ($value > 100 || ($max > 0 && $value > $max))) {
            throw new LocalizedException(
                __('The commercial discount cannot exceed %1 %.', $max > 0 ? $max : 100)
            );
        }
        $label = trim(strip_tags($label));
        if (mb_strlen($label) > self::LABEL_MAX_LENGTH) {
            $label = mb_substr($label, 0, self::LABEL_MAX_LENGTH);
        }
        $quote->setData(self::FIELD_TYPE, $type);
        $quote->setData(self::FIELD_VALUE, round($value, 4));
        $quote->setData(self::FIELD_LABEL, $label === '' ? null : $label);
    }

    public function remove(Quote $quote): void
    {
        foreach (self::FIELDS as $field) {
            $quote->setData($field, null);
        }
    }

    public function hasDiscount(Quote $quote): bool
    {
        return (string) $quote->getData(self::FIELD_TYPE) !== '' && (float) $quote->getData(self::FIELD_VALUE) > 0;
    }
}
