# Changelog — Maxcode_CommercialDiscount

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versionnage [SemVer](https://semver.org/lang/fr/).

## [1.0.1] - 2026-12-09 — Onglet Maxcode by eBusiness360.fr

### Modifié
- Onglet de configuration renommé « Maxcode by eBusiness360.fr ».

## [1.0.0] - 2026-12-05 — Première version

### Ajouté
- Remise commerciale sur Nouvelle commande et Modifier la commande de l'admin, et sur tout écran déclaré par un autre
  module (argument `controllers` de `Maxcode\CommercialDiscount\Model\AllowedScreens`, utilisé par Maxcode_Quote).
  Pourcentage ou montant (HT ou TTC selon le réglage de taxe), libellé modifiable, aucun code.
- Ajoutée à la remise native (`discount_amount`, `discount_description`), répartie au prorata sur les articles dont la
  case « Appliquer » est cochée, après les règles panier, jamais sur les frais de port ; TVA calculée sur les prix
  remisés ; facture, avoir, PDF, e-mails et exports la lisent comme un code promo.
- Reprise quand on modifie la commande, pas quand on la recommande. Recopiée de la quote vers la commande.
- Droit dédié « Remise commerciale » (Ventes › Commandes › Actions › Créer), vérifié côté serveur. Réglages :
  activer, libellé par défaut, remise maximale en %.
- Reprise des réglages de Maxcode_EasyAdminOrder 0.2.x, dont la remise est issue.
