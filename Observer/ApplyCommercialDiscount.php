<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Observer;

use Magento\Backend\Model\Session as AdminSession;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\AdminOrder\Create;
use Maxcode\CommercialDiscount\Model\AllowedScreens;
use Maxcode\CommercialDiscount\Model\CommercialDiscount;

/**
 * Enregistre la remise commerciale envoyée avec « Mettre à jour les articles et quantités » (Nouvelle commande,
 * Modifier la commande et les écrans déclarés dans AllowedScreens). Une valeur vide ou nulle retire la remise.
 * Droit dédié vérifié côté serveur.
 */
class ApplyCommercialDiscount implements ObserverInterface
{
    public const PARAM = 'maxcode_discount';
    public const ERROR_KEY = 'maxcode_discount_error';

    public function __construct(
        private readonly CommercialDiscount $commercialDiscount,
        private readonly AdminSession $adminSession,
        private readonly AllowedScreens $allowedScreens
    ) {
    }

    public function execute(Observer $observer): void
    {
        /** @var Create|null $create */
        $create = $observer->getEvent()->getData('order_create_model');
        $post = $observer->getEvent()->getData('request');
        if (!$create || !is_array($post)
            || !$this->allowedScreens->isAllowed()) {
            return;
        }
        $data = $post[self::PARAM] ?? null;
        if (!is_array($data)) {
            return;
        }
        $quote = $create->getQuote();
        $value = trim((string) ($data['value'] ?? ''));
        try {
            if ($value === '' || (float) str_replace(',', '.', $value) == 0.0) {
                if (!$this->commercialDiscount->hasDiscount($quote)) {
                    return;
                }
                if (!$this->commercialDiscount->isAvailable()) {
                    throw new LocalizedException(__('You are not allowed to give a commercial discount.'));
                }
                $this->commercialDiscount->remove($quote);
            } else {
                $this->commercialDiscount->apply(
                    $quote,
                    (string) ($data['type'] ?? ''),
                    $value,
                    (string) ($data['label'] ?? '')
                );
            }
            $create->setRecollect(true);
        } catch (LocalizedException $e) {
            $this->adminSession->setData(self::ERROR_KEY, $e->getMessage());
        }
    }
}
