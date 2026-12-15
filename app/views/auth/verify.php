<?php
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Vérification de l’adresse e-mail — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Vérification de l’adresse e-mail</h1>

		<?php if ($enAttente !== null && $enAttente !== $compte['email']): ?>
			<p>Un lien de confirmation a été envoyé à <strong><?= $escape($enAttente) ?></strong>.
				Votre adresse reste <strong><?= $escape($compte['email']) ?></strong> tant que vous n’avez pas confirmé.</p>
		<?php elseif ($compte['email_verified_at'] === null): ?>
			<p>Ouvrez le lien envoyé à <strong><?= $escape($compte['email']) ?></strong> pour accéder à l’application.</p>
			<p>Adresse erronée ? <a href="/profile">Corrigez-la dans votre profil</a>.</p>
		<?php else: ?>
			<p>Votre adresse <strong><?= $escape($compte['email']) ?></strong> est vérifiée.</p>
		<?php endif; ?>

		<?php if ($compte['email_verified_at'] === null || $enAttente !== null): ?>
			<form method="post" action="/verify-email/resend">
				<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
				<button type="submit">Renvoyer le lien</button>
			</form>
		<?php endif; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
