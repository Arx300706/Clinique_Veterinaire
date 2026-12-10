<?php
use app\models\OrderModel;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Commandes — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Commandes</h1>
		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<strong><?= $message['type'] === 'erreur' ? 'Erreur' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?>
			</p>
		<?php endif; ?>

		<p><a class="bouton" href="/orders/create">Nouvelle commande</a></p>
		<p><?= (int) $total ?> commande(s)</p>

		<?php if ($orders === []): ?>
			<p class="vide">Aucune commande pour le moment.</p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr><th scope="col">N°</th><th scope="col">Date</th><th scope="col">Client</th><th scope="col">Créée par</th><th scope="col">Statut</th><th scope="col">Total</th></tr>
				</thead>
				<tbody>
					<?php foreach ($orders as $order): ?>
						<tr>
							<td><a href="/orders/<?= (int) $order['id_order'] ?>"><?= (int) $order['id_order'] ?></a></td>
							<td><?= $escape($order['date']) ?></td>
							<td><?= $escape($order['client_prenom'] . ' ' . $order['client_nom']) ?></td>
							<td><?= $escape($order['auteur']) ?></td>
							<td><?= $escape(OrderModel::STATUTS[$order['statut']] ?? $order['statut']) ?></td>
							<td><?= $prix($order['total']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<nav aria-label="Pagination">
				<?php if ($page > 1): ?>
					<a href="/orders?page=<?= $page - 1 ?>">Précédent</a>
				<?php endif; ?>
				<span>Page <?= (int) $page ?> sur <?= (int) $nbPages ?></span>
				<?php if ($page < $nbPages): ?>
					<a href="/orders?page=<?= $page + 1 ?>">Suivant</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
