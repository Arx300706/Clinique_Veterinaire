<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$invalide = static fn (string $nom): string => isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '';
$erreur = static fn (string $nom): string => isset($errors[$nom])
	? '<br><strong id="erreur-' . $nom . '">Erreur : ' . $escape($errors[$nom]) . '</strong>' : '';
$ariane = ['Mon profil' => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Mon profil — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Mon profil</h1>
		<?php if ($errors !== []): ?>
			<p role="alert">Le formulaire contient des erreurs. Corrigez les champs signalés.</p>
		<?php endif; ?>

		<p>Rôle : <strong><?= $escape($role) ?></strong> (seul un administrateur peut le changer).</p>

		<h2>Mes informations</h2>
		<form method="post" action="/profile">
			<input type="hidden" name="jeton" value="<?= $escape($jetonProfil) ?>">
			<p>
				<label for="nom">Nom complet</label><br>
				<input id="nom" name="nom" type="text" maxlength="100" required autocomplete="name" value="<?= $escape($data['nom']) ?>" <?= $invalide('nom') ?>>
				<?= $erreur('nom') ?>
			</p>
			<p>
				<label for="email">E-mail</label><br>
				<input id="email" name="email" type="email" maxlength="254" required autocomplete="username" value="<?= $escape($data['email']) ?>" <?= $invalide('email') ?>>
				<?= $erreur('email') ?>
			</p>
			<p>
				<label for="mot_de_passe_actuel">Mot de passe actuel (seulement pour changer d’e-mail)</label><br>
				<input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" <?= $invalide('mot_de_passe_actuel') ?>>
				<?= $erreur('mot_de_passe_actuel') ?>
			</p>
			<button type="submit">Enregistrer</button>
		</form>

		<h2>Changer mon mot de passe</h2>
		<form method="post" action="/profile/password">
			<input type="hidden" name="jeton" value="<?= $escape($jetonMotDePasse) ?>">
			<p>
				<label for="ancien">Ancien mot de passe</label><br>
				<input id="ancien" name="ancien" type="password" required autocomplete="current-password" <?= $invalide('ancien') ?>>
				<?= $erreur('ancien') ?>
			</p>
			<p>
				<label for="nouveau">Nouveau mot de passe (8 caractères minimum)</label><br>
				<input id="nouveau" name="nouveau" type="password" minlength="8" maxlength="72" required autocomplete="new-password" <?= $invalide('nouveau') ?>>
				<?= $erreur('nouveau') ?>
			</p>
			<p>
				<label for="confirmation">Confirmer le nouveau mot de passe</label><br>
				<input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" <?= $invalide('confirmation') ?>>
				<?= $erreur('confirmation') ?>
			</p>
			<button type="submit">Changer le mot de passe</button>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
