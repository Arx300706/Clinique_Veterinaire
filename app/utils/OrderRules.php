<?php
declare(strict_types=1);

namespace app\utils;

/** Qui peut faire quoi sur une commande (voir docs/ROLES-ET-DROITS.md). Utilisé par le contrôleur et les vues. */
class OrderRules
{
    /** Lignes modifiables : en cours par son auteur ou par un gestionnaire. */
    public static function peutModifier(?array $utilisateur, array $order): bool
    {
        if (Auth::aLeRole($utilisateur, 'gestionnaire')) {
            return $order['statut'] === 'en_cours';
        }

        return $order['statut'] === 'en_cours' && self::estAuteur($utilisateur, $order);
    }

    /** Statut suivant que cette personne peut donner, ou null. */
    public static function statutSuivant(?array $utilisateur, array $order): ?string
    {
        $gestionnaire = Auth::aLeRole($utilisateur, 'gestionnaire');

        if ($order['statut'] === 'en_cours' && ($gestionnaire || self::estAuteur($utilisateur, $order))) {
            return 'validee';
        }

        return $order['statut'] === 'validee' && $gestionnaire ? 'payee' : null;
    }

    public static function peutAnnuler(?array $utilisateur, array $order): bool
    {
        return Auth::aLeRole($utilisateur, 'gestionnaire') && in_array($order['statut'], ['en_cours', 'validee'], true);
    }

    /** Une commande payée est conservée ; seuls les états en cours ou annulé sont supprimables. */
    public static function peutSupprimer(?array $utilisateur, array $order): bool
    {
        return Auth::aLeRole($utilisateur, 'gestionnaire') && in_array($order['statut'], ['en_cours', 'annulee'], true);
    }

    private static function estAuteur(?array $utilisateur, array $order): bool
    {
        return $utilisateur !== null && (int) $utilisateur['id_user'] === (int) $order['id_user'];
    }
}
