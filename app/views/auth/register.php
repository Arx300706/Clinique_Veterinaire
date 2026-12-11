<?php
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
// nom du champ => [libellé, type, autocomplete]
$champs = [
	'nom' => ['Nom complet', 'text', 'name'],
	'email' => ['E-mail', 'email', 'username'],
	'mot_de_passe' => ['Mot de passe (8 caractères minimum)', 'password', 'new-password'],
	'confirmation' => ['Confirmer le mot de passe', 'password', 'new-password'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Inscription — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Créer un compte</h1>

		<?php if (!empty($message)): ?>
			<p role="alert"><strong>Attention :</strong> <?= $escape($message['texte']) ?></p>
		<?php endif; ?>
		<?php if ($errors !== []): ?>
			<p role="alert">Le formulaire contient des erreurs.</p>
		<?php endif; ?>

		<form method="post" action="/register">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<?php foreach ($champs as $nom => [$libelle, $type, $auto]): ?>
				<p>
					<label for="<?= $nom ?>"><?= $libelle ?></label><br>
					<?php /* un mot de passe n'est jamais réaffiché */ ?>
					<input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>" required autocomplete="<?= $auto ?>"
						<?= $nom === 'nom' ? 'maxlength="100"' : '' ?>
						<?= $nom === 'email' ? 'maxlength="254"' : '' ?>
						<?= $nom === 'mot_de_passe' ? 'minlength="8" maxlength="72"' : '' ?>
						value="<?= $type === 'password' ? '' : $escape($data[$nom]) ?>"
						<?= isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '' ?>>
					<?php if (isset($errors[$nom])): ?>
						<br><strong id="erreur-<?= $nom ?>">Erreur : <?= $escape($errors[$nom]) ?></strong>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
			<button type="submit">S’inscrire</button>
		</form>

		<p><a href="/login">J’ai déjà un compte</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
