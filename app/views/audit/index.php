<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$params = array_filter($filtres, static fn (string $value): bool => $value !== '');
$actionLabels = [
    'auth.login_failed' => 'Connexion échouée',
    'auth.login_succeeded' => 'Connexion réussie',
    'customer.soft_delete' => 'Suppression logique d’un client',
    'product.soft_delete' => 'Suppression logique d’un produit/soin',
    'order.soft_delete' => 'Suppression logique d’une commande',
    'customer.permanent_delete' => 'Suppression définitive d’un client',
    'product.permanent_delete' => 'Suppression définitive d’un produit/soin',
    'order.permanent_delete' => 'Suppression définitive d’une commande',
    'customer.restored' => 'Restauration d’un client',
    'product.restored' => 'Restauration d’un produit/soin',
    'order.restored' => 'Restauration d’une commande',
    'user.role_changed' => 'Changement de rôle',
];
$roleLabels = [
    'visiteur' => 'Visiteur',
    'utilisateur' => 'Utilisateur',
    'gestionnaire' => 'Gestionnaire',
    'administrateur' => 'Administrateur',
    'inconnu' => 'Inconnu (ancienne entrée)',
];
$resultLabels = ['success' => 'Réussie', 'denied' => 'Refusée', 'failure' => 'Échec', 'unknown' => 'Inconnu'];
$pageParams = $params;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Journal d’audit — Clinique Vétérinaire</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/../partials/menu.php'; ?>
    <main>
        <h1>Journal des actions sensibles</h1>
        <p><?= (int) $total ?> événement(s) correspondent aux filtres.</p>

        <form method="get" action="/admin/journal" class="filtres">
            <label for="filtre-action">Action</label>
            <select id="filtre-action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= $escape($action) ?>" <?= $filtres['action'] === $action ? 'selected' : '' ?>>
                        <?= $escape($actionLabels[$action] ?? $action) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="filtre-utilisateur">Utilisateur</label>
            <select id="filtre-utilisateur" name="utilisateur">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <option value="<?= (int) $utilisateur['id_user'] ?>" <?= $filtres['utilisateur'] === (string) $utilisateur['id_user'] ? 'selected' : '' ?>>
                        <?= $escape($utilisateur['nom'] . ' — ' . $utilisateur['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="filtre-du">Du</label>
            <input id="filtre-du" type="date" name="du" value="<?= $escape($filtres['du']) ?>">
            <label for="filtre-au">Au</label>
            <input id="filtre-au" type="date" name="au" value="<?= $escape($filtres['au']) ?>">
            <button type="submit">Filtrer</button>
            <a href="/admin/journal">Effacer les filtres</a>
        </form>

        <?php if ($evenements === []): ?>
            <p class="vide">Aucun événement ne correspond aux filtres.</p>
        <?php else: ?>
            <div class="tableau">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Date (UTC)</th>
                            <th scope="col">Acteur</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Action</th>
                            <th scope="col">Cible</th>
                            <th scope="col">Résultat</th>
                            <th scope="col">Détails</th>
                            <th scope="col">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evenements as $evenement): ?>
                            <?php
                            $acteur = $evenement['actor_name'] !== null
                                ? $evenement['actor_name'] . ' (' . $evenement['actor_email'] . ')'
                                : ($evenement['actor_user_id'] === null ? 'Visiteur / non connecté' : 'Compte supprimé');
                            $cible = $evenement['target_type'] === null
                                ? '—'
                                : $evenement['target_type'] . ($evenement['target_id'] === null ? '' : ' #' . $evenement['target_id']);
                            ?>
                            <tr>
                                <td><?= $escape($evenement['created_at']) ?></td>
                                <td><?= $escape($acteur) ?></td>
                                <td><?= $escape($evenement['actor_role'] === null ? 'Non enregistré (ancienne entrée)' : ($roleLabels[$evenement['actor_role']] ?? $evenement['actor_role'])) ?></td>
                                <td><?= $escape($actionLabels[$evenement['action']] ?? $evenement['action']) ?></td>
                                <td><?= $escape($cible) ?></td>
                                <td><?= $escape($resultLabels[$evenement['result']] ?? $evenement['result']) ?></td>
                                <td><code><?= $escape($evenement['details'] ?? '—') ?></code></td>
                                <td><?= $escape($evenement['ip_address'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($nbPages > 1): ?>
            <nav aria-label="Pagination du journal">
                <?php if ($page > 1): ?>
                    <a href="/admin/journal?<?= $escape(http_build_query($pageParams + ['page' => $page - 1])) ?>">Précédent</a>
                <?php endif; ?>
                <span>Page <?= (int) $page ?> sur <?= (int) $nbPages ?></span>
                <?php if ($page < $nbPages): ?>
                    <a href="/admin/journal?<?= $escape(http_build_query($pageParams + ['page' => $page + 1])) ?>">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
