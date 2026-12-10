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
 * Reprend la remise commerciale de Maxcode_EasyAdminOrder (versions 0.2.x, où elle est née) quand elle existe :
 * réglages (activation, libellé par défaut, plafond) et remises déjà saisies sur les paniers admin et les commandes
 * (colonnes maxcode_eao_discount_*, conservées par EasyAdminOrder jusqu'à sa version suivante). Sinon rien.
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
        $this->copyColumns('quote');
        $this->copyColumns('sales_order');
        return $this;
    }

    private function copyColumns(string $name): void
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable($name);
        if (!$connection->tableColumnExists($table, 'maxcode_eao_discount_type')) {
            return;
        }
        $connection->update(
            $table,
            [
                'maxcode_discount_type' => new \Zend_Db_Expr('maxcode_eao_discount_type'),
                'maxcode_discount_value' => new \Zend_Db_Expr('maxcode_eao_discount_value'),
                'maxcode_discount_label' => new \Zend_Db_Expr('maxcode_eao_discount_label'),
            ],
            'maxcode_eao_discount_type IS NOT NULL AND maxcode_discount_type IS NULL'
        );
    }

    public static function getDependencies(): array
    {
        return [KeepModuleEnabledOnUpgrade::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
