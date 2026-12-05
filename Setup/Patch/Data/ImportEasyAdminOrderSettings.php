<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Reprend les réglages de la remise commerciale de Maxcode_EasyAdminOrder (versions 0.2.x, où elle est née) quand
 * ils existent : activation, libellé par défaut, plafond. Sans ces réglages, rien n'est écrit.
 */
class ImportEasyAdminOrderSettings implements DataPatchInterface
{
    private const MAP = [
        'maxcode_easy_admin_order/commercial_discount/enabled' => 'maxcode_commercial_discount/general/enabled',
        'maxcode_easy_admin_order/commercial_discount/label' => 'maxcode_commercial_discount/general/label',
        'maxcode_easy_admin_order/commercial_discount/max_percent' => 'maxcode_commercial_discount/general/max_percent',
    ];

    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('core_config_data');
        foreach (self::MAP as $old => $new) {
            $rows = $connection->fetchAll(
                $connection->select()->from($table, ['scope', 'scope_id', 'value'])->where('path = ?', $old)
            );
            foreach ($rows as $row) {
                $connection->insertOnDuplicate($table, [
                    'scope' => $row['scope'],
                    'scope_id' => $row['scope_id'],
                    'path' => $new,
                    'value' => $row['value'],
                ], ['value']);
            }
        }
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
