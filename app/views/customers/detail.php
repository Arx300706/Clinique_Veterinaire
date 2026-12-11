<?php
$escape = static fn ($value): string => htmlspecialchars(
	(string) ($value ?? ''),
	ENT_QUOTES | ENT_SUBSTITUTE,
	'UTF-8'
);
$ariane = $customer === null ? [] : ['Clients' => \app\utils\Liste::derniere('/customers'), $customer['prenom'] . ' ' . $customer['nom'] => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $customer === null ? 'Client introuvable' : 'Fiche client — Clinique Vétérinaire' ?></title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<?php if ($customer === null): ?>
			<h1>404 — Client introuvable</h1>
			<p>Ce client n’existe pas ou n’est plus disponible.</p>
		<?php else: ?>
			<h1>Fiche de <?= $escape($customer['prenom']) ?> <?= $escape($customer['nom']) ?></h1>

			<p>
				<a class="bouton" href="/customers/<?= (int) $customer['id_customer'] ?>/edit">Modifier</a>
				<?php if (\app\utils\Auth::aLeRole($utilisateur ?? null, 'gestionnaire')): ?>
					<a class="bouton danger" href="/customers/<?= (int) $customer['id_customer'] ?>/delete">Supprimer</a>
				<?php endif; ?>
			</p>

			<section aria-labelledby="coordonnees-title">
				<h2 id="coordonnees-title">Coordonnées</h2>
				<dl>
					<dt>E-mail</dt>
					<dd><?= $escape($customer['email'] ?? '—') ?></dd>
					<dt>Téléphone</dt>
					<dd><?= $escape($customer['telephone']) ?></dd>
					<dt>Adresse</dt>
					<dd><?= $escape($customer['adresse'] ?? '—') ?></dd>
				</dl>
			</section>

			<section aria-labelledby="commandes-title">
				<h2 id="commandes-title">Commandes et consultations</h2>
				<p><a href="/orders/create?client=<?= (int) $customer['id_customer'] ?>">Nouvelle commande pour ce client</a></p>
				<?php if ($orders === []): ?>
					<p class="vide">Aucune commande ou consultation pour ce client. Utilisez « Nouvelle commande pour ce client » pour en créer une.</p>
				<?php else: ?>
					<div class="tableau">
					<table>
						<thead>
							<tr>
								<th scope="col">N°</th>
								<th scope="col">Date</th>
								<th scope="col">Statut</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($orders as $order): ?>
								<tr>
									<td><a href="/orders/<?= (int) $order['id_order'] ?>"><?= (int) $order['id_order'] ?></a></td>
									<td><?= $escape($order['date']) ?></td>
									<td><?= $escape(\app\models\OrderModel::STATUTS[$order['statut']] ?? $order['statut']) ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<p><a href="<?= $escape(\app\utils\Liste::derniere('/customers')) ?>">Retour à la liste des clients</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>