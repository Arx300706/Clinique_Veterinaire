<?php
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$champs = [
	'mot_de_passe' => 'Nouveau mot de passe (8 caractères minimum)',
	'confirmation' => 'Confirmer le nouveau mot de passe',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Nouveau mot de passe — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Nouveau mot de passe</h1>

		<?php if (!$valide): ?>
			<p role="alert"><strong>Erreur :</strong> ce lien n’est plus valable : il a expiré, a déjà été utilisé ou est incomplet.</p>
			<p><a href="/forgot-password">Demander un nouveau lien</a></p>
		<?php else: ?>
			<?php if ($errors !== []): ?>
				<p role="alert">Le formulaire contient des erreurs.</p>
			<?php endif; ?>

			<form method="post" action="/reset-password">
				<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
				<input type="hidden" name="token" value="<?= $escape($token) ?>">
				<?php foreach ($champs as $nom => $libelle): ?>
					<p>
						<label for="<?= $nom ?>"><?= $libelle ?></label><br>
						<input id="<?= $nom ?>" name="<?= $nom ?>" type="password" required minlength="8" maxlength="72" autocomplete="new-password"
							<?= isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '' ?>>
						<?php if (isset($errors[$nom])): ?>
							<br><strong id="erreur-<?= $nom ?>">Erreur : <?= $escape($errors[$nom]) ?></strong>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
				<button type="submit">Enregistrer le mot de passe</button>
			</form>
		<?php endif; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
