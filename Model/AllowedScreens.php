<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Model;

use Magento\Framework\App\RequestInterface;

/**
 * Écrans de l'admin où la remise commerciale est proposée et reçue : Nouvelle commande et Modifier la commande, plus
 * ceux qu'un autre module déclare en di.xml (argument « controllers », nom du contrôleur sans le nom de route).
 */
class AllowedScreens
{
    /**
     * @param array<string, string> $controllers
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly array $controllers = []
    ) {
    }

    public function isAllowed(): bool
    {
        return in_array((string) $this->request->getControllerName(), $this->getControllers(), true);
    }

    /**
     * @return string[]
     */
    public function getControllers(): array
    {
        return array_values(array_unique(array_merge(['order_create', 'order_edit'], array_values($this->controllers))));
    }
}
