<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ariane = [($retour === '/trash' ? 'Corbeille' : 'Fiche') => $retour, 'Suppression' => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $escape($titre) ?> — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/partials/menu.php'; ?>
	<main>
		<h1><?= $escape($titre) ?></h1>
		<p><?= $escape($texte) ?></p>
		<form method="post" action="<?= $escape($action) ?>">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<button type="submit" class="danger"><?= $escape($bouton) ?></button>
			<a href="<?= $escape($retour) ?>">Retour</a>
		</form>
	</main>
	<?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
