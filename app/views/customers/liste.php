<?php
$customers = $customers ?? [];
$escape = static fn ($value): string => htmlspecialchars(
	(string) ($value ?? ''),
	ENT_QUOTES | ENT_SUBSTITUTE,
	'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Clients — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Liste des clients</h1>
		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<strong><?= $message['type'] === 'erreur' ? 'Erreur' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?>
			</p>
		<?php endif; ?>

		<p><a class="bouton" href="/customers/create">Nouveau client</a></p>
		<p><?= (int) $total ?> client(s)</p>

		<?php if ($customers === []): ?>
			<p class="vide">Aucun client à afficher pour le moment. Utilisez « Nouveau client » pour en ajouter un.</p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr>
						<th scope="col">Nom</th>
						<th scope="col">Prénom</th>
						<th scope="col">E-mail</th>
						<th scope="col">Téléphone</th>
						<th scope="col">Adresse</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($customers as $customer): ?>
						<tr>
							<td><a href="/customers/<?= (int) $customer['id_customer'] ?>"><?= $escape($customer['nom']) ?></a></td>
							<td><?= $escape($customer['prenom']) ?></td>
							<td><?= $escape($customer['email'] ?? '—') ?></td>
							<td><?= $escape($customer['telephone']) ?></td>
							<td><?= $escape($customer['adresse'] ?? '—') ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<nav aria-label="Pagination">
				<?php if ($page > 1): ?>
					<a href="/customers?page=<?= $page - 1 ?>">Précédent</a>
				<?php endif; ?>
				<span>Page <?= (int) $page ?> sur <?= (int) $nbPages ?></span>
				<?php if ($page < $nbPages): ?>
					<a href="/customers?page=<?= $page + 1 ?>">Suivant</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>

		<p><a href="/">Retour à l’accueil</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
