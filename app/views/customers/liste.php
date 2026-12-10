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
</head>
<body>
	<main>
		<h1>Liste des clients</h1>
		<p><?= count($customers) ?> client(s)</p>

		<?php if ($customers === []): ?>
			<p>Aucun client à afficher pour le moment.</p>
		<?php else: ?>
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
		<?php endif; ?>

		<p><a href="/">Retour à l’accueil</a></p>
	</main>
</body>
</html>
