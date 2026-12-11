<?php
declare(strict_types=1);

namespace app\utils;

/** Qui peut faire quoi sur une commande (voir docs/ROLES-ET-DROITS.md). Utilisé par le contrôleur et les vues. */
class OrderRules
{
    /** Lignes modifiables : en brouillon par son auteur ; brouillon ou validée par le gestionnaire. */
    public static function peutModifier(?array $utilisateur, array $order): bool
    {
        if (Auth::aLeRole($utilisateur, 'gestionnaire')) {
            return in_array($order['statut'], ['draft', 'validated'], true);
        }

        return $order['statut'] === 'draft' && self::estAuteur($utilisateur, $order);
    }

    /** Statut suivant que cette personne peut donner, ou null. */
    public static function statutSuivant(?array $utilisateur, array $order): ?string
    {
        $gestionnaire = Auth::aLeRole($utilisateur, 'gestionnaire');

        if ($order['statut'] === 'draft' && ($gestionnaire || self::estAuteur($utilisateur, $order))) {
            return 'validated';
        }

        return $order['statut'] === 'validated' && $gestionnaire ? 'delivered' : null;
    }

    public static function peutAnnuler(?array $utilisateur, array $order): bool
    {
        return Auth::aLeRole($utilisateur, 'gestionnaire') && in_array($order['statut'], ['draft', 'validated'], true);
    }

    /** Une commande validée ou livrée fait partie de l'historique : il faut d'abord l'annuler. */
    public static function peutSupprimer(?array $utilisateur, array $order): bool
    {
        return Auth::aLeRole($utilisateur, 'gestionnaire') && in_array($order['statut'], ['draft', 'cancelled'], true);
    }

    private static function estAuteur(?array $utilisateur, array $order): bool
    {
        return $utilisateur !== null && (int) $utilisateur['id_user'] === (int) $order['id_user'];
    }
}
