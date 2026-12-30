# Maxcode Commercial Discount for Magento 2

**English** · [Français](#français)

Give a customer a discount from the back office without creating a coupon code. On New Order, Edit Order and the
quote screens of Maxcode Quote, a **Commercial discount** field sits next to the discount code: type a percentage
or an amount, and an optional label.

- Spread over the items whose **Apply** box is ticked in the Discount column, after cart price rules, never on
  shipping.
- Added to the native discount: totals, invoices, credit memos, PDF, e-mails and exports show it like a discount
  code, and VAT is calculated on the discounted prices.
- Kept when you edit an order, not when you reorder.
- Reserved to the roles that have **Sales › Orders › Actions › Create › Commercial discount**, checked on the
  server. A maximum percentage can be set.

Settings: **Stores › Configuration › Maxcode by eBusiness360.fr › Commercial Discount**.

## Français

Accordez une remise depuis l'admin sans créer de code promo. Sur Nouvelle commande, Modifier la commande et les
écrans de devis de Maxcode Quote, un champ **Remise commerciale** se place à côté du code promo : un pourcentage ou
un montant, et un libellé facultatif.

- Répartie sur les articles dont la case **Appliquer** est cochée dans la colonne Remise, après les règles panier,
  jamais sur le port.
- Ajoutée à la remise native : totaux, factures, avoirs, PDF, e-mails et exports l'affichent comme un code promo, et
  la TVA est calculée sur les prix remisés.
- Reprise quand on modifie une commande, pas quand on la recommande.
- Réservée aux rôles qui ont **Ventes › Commandes › Actions › Créer › Remise commerciale**, vérifié côté serveur. Un
  pourcentage maximal peut être réglé.

Réglages : **Magasins › Configuration › Maxcode by eBusiness360.fr › Remise commerciale**. Le module s'installe
désactivé (« Activer » à Non) ; sur un site où une version précédente tournait déjà, la mise à jour le garde activé.

## Installation

```bash
bin/magento maintenance:enable
composer require "maxcode/module-commercial-discount:*"
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy fr_FR en_US
bin/magento cache:flush
bin/magento maintenance:disable
```

- **Update**: the same commands, with `composer update "maxcode/*"` instead of the `composer require` line.
- Replace `fr_FR en_US` with the languages of your store and its admin.
- Developer mode: skip `setup:di:compile` and `setup:static-content:deploy`.

- **Mise à jour** : les mêmes commandes, avec `composer update "maxcode/*"` à la place de la ligne `composer require`.
- Remplacez `fr_FR en_US` par les langues de votre boutique et de son administration.
- Mode développeur : sautez `setup:di:compile` et `setup:static-content:deploy`.
