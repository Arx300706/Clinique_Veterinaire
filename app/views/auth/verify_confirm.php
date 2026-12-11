<?php
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Confirmer mon adresse — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1>Confirmer mon adresse</h1>

		<?php if ($email === null): ?>
			<p role="alert"><strong>Erreur :</strong> ce lien n’est plus valable : il a expiré, a déjà été utilisé ou est incomplet.</p>
			<p>Connectez-vous pour <a href="/verify-email">demander un nouveau lien</a>.</p>
		<?php else: ?>
			<p>Confirmer l’adresse <strong><?= $escape($email) ?></strong> ?</p>
			<form method="post" action="/verify-email/confirm">
				<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
				<input type="hidden" name="token" value="<?= $escape($token) ?>">
				<button type="submit">Confirmer mon adresse</button>
			</form>
		<?php endif; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
