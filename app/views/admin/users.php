<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$roles = ['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des rôles — Clinique Vétérinaire</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/../partials/menu.php'; ?>
    <main>
        <h1>Gestion des rôles</h1>
        <p>Seul un administrateur peut modifier les rôles. Vous ne pouvez pas modifier votre propre rôle ni retirer le dernier rôle administrateur.</p>
        <?php if ($message !== null): ?>
            <p role="status"><?= $escape($message['texte']) ?></p>
        <?php endif; ?>
        <div class="tableau">
            <table>
                <thead><tr><th>Compte</th><th>E-mail</th><th>Rôle actuel</th><th>Modifier le rôle</th></tr></thead>
                <tbody>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <tr>
                            <td><?= $escape($utilisateur['nom']) ?><?= (int) $utilisateur['id_user'] === (int) $acteur['id_user'] ? ' (vous)' : '' ?></td>
                            <td><?= $escape($utilisateur['email']) ?></td>
                            <td><?= $escape($roles[$utilisateur['role']] ?? $utilisateur['role']) ?></td>
                            <td>
                                <?php if ((int) $utilisateur['id_user'] === (int) $acteur['id_user']): ?>
                                    Non modifiable ici
                                <?php else: ?>
                                    <form method="post" action="/admin/users/<?= (int) $utilisateur['id_user'] ?>/role">
                                        <input type="hidden" name="csrf" value="<?= $escape(\app\utils\Session::jetonCsrf()) ?>">
                                        <label for="role-<?= (int) $utilisateur['id_user'] ?>">Nouveau rôle pour <?= $escape($utilisateur['nom']) ?></label>
                                        <select id="role-<?= (int) $utilisateur['id_user'] ?>" name="role">
                                            <?php foreach ($roles as $role => $libelle): ?>
                                                <option value="<?= $escape($role) ?>" <?= $utilisateur['role'] === $role ? 'selected' : '' ?>><?= $escape($libelle) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit">Enregistrer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
