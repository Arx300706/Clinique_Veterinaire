<?php
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$errors = $errors ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Connexion — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Connexion</h1>

		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>"><strong><?= $message['type'] === 'erreur' ? 'Attention' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?></p>
		<?php endif; ?>
		<?php if (!empty($deconnecte)): ?>
			<p role="status"><strong>Succès :</strong> Vous êtes déconnecté.</p>
		<?php endif; ?>
		<?php if ($erreur !== null): ?>
			<p role="alert"><strong>Erreur :</strong> <?= $escape($erreur) ?></p>
		<?php endif; ?>

		<form method="post" action="/login">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<p>
				<label for="email">E-mail</label><br>
				<input id="email" name="email" type="email" maxlength="254" required autocomplete="username" value="<?= $escape($email) ?>"
					<?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
				<?php if (isset($errors['email'])): ?><br><strong id="erreur-email">Erreur : <?= $escape($errors['email']) ?></strong><?php endif; ?>
			</p>
			<p>
				<label for="mot_de_passe">Mot de passe</label><br>
				<input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password"
					<?= isset($errors['mot_de_passe']) ? 'aria-invalid="true" aria-describedby="erreur-mot-de-passe"' : '' ?>>
				<?php if (isset($errors['mot_de_passe'])): ?><br><strong id="erreur-mot-de-passe">Erreur : <?= $escape($errors['mot_de_passe']) ?></strong><?php endif; ?>
			</p>
			<button type="submit">Se connecter</button>
		</form>

		<p><a href="/register">Créer un compte</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
