<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Maxcode\CommercialDiscount\Model\CommercialDiscount;

/**
 * « Modifier » une commande recrée le panier depuis la commande : la remise commerciale y est reprise. Pas pour
 * « Recommander », qui part d'un nouveau prix.
 */
class RestoreCommercialDiscount implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $quote = $observer->getEvent()->getData('quote');
        if (!$order instanceof Order || !$quote instanceof Quote || $order->getReordered()) {
            return;
        }
        foreach (CommercialDiscount::FIELDS as $field) {
            $quote->setData($field, $order->getData($field));
        }
    }
}
