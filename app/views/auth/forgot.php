<?php $escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Mot de passe oublié — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Mot de passe oublié</h1>

		<?php if ($envoye): ?>
			<p role="status"><strong>Demande enregistrée :</strong> si un compte existe pour cette adresse, un lien de
				réinitialisation vient d’être envoyé. Il est valable <?= (int) $validite ?> minutes.
				Au-delà de <?= (int) $maximum ?> demandes par heure, aucun nouveau lien n’est envoyé.</p>
		<?php endif; ?>

		<p>Indiquez l’adresse e-mail de votre compte pour recevoir un lien de réinitialisation.</p>

		<form method="post" action="/forgot-password">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<p>
				<label for="email">E-mail</label><br>
				<input id="email" name="email" type="email" maxlength="254" required autocomplete="username" value="<?= $escape($email) ?>"
					<?= $erreur !== null ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
				<?php if ($erreur !== null): ?><br><strong id="erreur-email">Erreur : <?= $escape($erreur) ?></strong><?php endif; ?>
			</p>
			<button type="submit">Envoyer le lien</button>
		</form>

		<p><a href="/login">Retour à la connexion</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
