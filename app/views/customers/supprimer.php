<?php
$escape = static fn ($value): string => htmlspecialchars(
	(string) ($value ?? ''),
	ENT_QUOTES | ENT_SUBSTITUTE,
	'UTF-8'
);
$idClient = (int) $customer['id_customer'];
$ariane = ['Clients' => \app\utils\Liste::derniere('/customers'), $customer['prenom'] . ' ' . $customer['nom'] => '/customers/' . $idClient, 'Supprimer' => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Supprimer un client — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Supprimer ce client ?</h1>
		<p>Vous allez supprimer <strong><?= $escape($customer['prenom']) ?> <?= $escape($customer['nom']) ?></strong>.</p>
		<?php if ($nbCommandes > 0): ?>
			<p>Ce client a <?= (int) $nbCommandes ?> commande(s). Elles seront conservées.</p>
		<?php endif; ?>

		<form method="post" action="/customers/<?= $idClient ?>/delete">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<button type="submit" class="danger">Oui, supprimer</button>
			<a href="/customers/<?= $idClient ?>">Annuler</a>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
