/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_CommercialDiscount
 *
 * Remise commerciale : envoyée avec « Mettre à jour les articles et quantités » (order.itemsUpdate) et appliquée dès
 * qu'un champ change. Écouteurs posés une seule fois sur le document : le bloc est rechargé à chaque mise à jour.
 */
define(['jquery'], function ($) {
    'use strict';

    var bound = false;

    return function () {
        if (bound) {
            return;
        }
        bound = true;

        // L'objet order de Magento est créé après ce bloc au premier affichage : on l'attend.
        function wrap() {
            var order = window.order;
            if (!order || typeof order.itemsUpdate !== 'function') {
                window.setTimeout(wrap, 200);
                return;
            }
            if (order.maxcodeCdWrapped) {
                return;
            }
            var original = order.itemsUpdate;
            order.itemsUpdate = function () {
                var box = $('[data-maxcode-cd]');
                if (box.length) {
                    this.productConfigureAddFields = this.productConfigureAddFields || {};
                    this.productConfigureAddFields['maxcode_discount[value]'] = box.find('[data-cd=value]').val();
                    this.productConfigureAddFields['maxcode_discount[type]'] = box.find('[data-cd=type]').val();
                    this.productConfigureAddFields['maxcode_discount[label]'] = box.find('[data-cd=label]').val();
                }
                return original.apply(this, arguments);
            };
            order.maxcodeCdWrapped = true;
        }
        function update() {
            if (window.order && typeof window.order.itemsUpdate === 'function') {
                window.order.itemsUpdate();
            }
        }
        wrap();
        $(document).on('change', '[data-maxcode-cd] [data-cd]', update);
        $(document).on('keydown', '[data-maxcode-cd] input[data-cd]', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                $(this).trigger('blur');
            }
        });
        $(document).on('click', '[data-maxcode-cd] [data-cd=remove]', function () {
            $('[data-maxcode-cd] [data-cd=value]').val('');
            update();
        });
    };
});
