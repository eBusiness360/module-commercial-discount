<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 */
declare(strict_types=1);

namespace Maxcode\CommercialDiscount\Setup\Patch\Data;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchHistory;

/**
 * « Activer » vaut Non à l'installation (1.1.0).
 *
 * Sur un site où le module tournait déjà, on l'enregistre à Oui pour que la mise à jour ne coupe rien.
 * Installation existante : ImportEasyAdminOrderSettings déjà appliqué (ce patch passe désormais après celui-ci, voir
 * sa méthode getDependencies). Une valeur déjà enregistrée n'est jamais remplacée.
 */
class KeepModuleEnabledOnUpgrade implements DataPatchInterface
{
    private const PATH_ENABLED = 'maxcode_commercial_discount/general/enabled';

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly PatchHistory $patchHistory
    ) {
    }

    public function apply(): self
    {
        if (!$this->patchHistory->isApplied(ImportEasyAdminOrderSettings::class)) {
            return $this;
        }

        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');
        $exists = (bool) $connection->fetchOne(
            $connection->select()
                ->from($table, ['config_id'])
                ->where('path = ?', self::PATH_ENABLED)
                ->where('scope = ?', ScopeConfigInterface::SCOPE_TYPE_DEFAULT)
                ->where('scope_id = ?', 0)
        );
        if (!$exists) {
            $connection->insert($table, [
                'scope' => ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                'scope_id' => 0,
                'path' => self::PATH_ENABLED,
                'value' => '1',
            ]);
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
