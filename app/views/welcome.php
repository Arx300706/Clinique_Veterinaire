<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Clinique Vétérinaire</title>
	<?php include __DIR__ . '/partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/partials/menu.php'; ?>
	<main class="etroit">
	<h1><?= htmlspecialchars($message ?? 'Clinique Vétérinaire') ?></h1>
	<p>Application de gestion – FlightPHP + SQLite.</p>
	<p><a href="/login">Se connecter</a> — <a href="/register">Créer un compte</a></p>
	</main>
	<?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
