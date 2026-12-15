<?php
use app\utils\Liste;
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
		<p><a class="bouton" href="/orders/create">Nouvelle commande</a></p>
		<form class="filtres" method="get" action="/orders" role="search">
			<label>Recherche
				<input type="search" name="q" maxlength="100" value="<?= $escape($params['q']) ?>" placeholder="Client, auteur ou numéro">
			</label>
			<label>Statut
				<select name="statut">
					<option value="">Tous</option>
					<?php foreach (OrderModel::STATUTS as $code => $libelle): ?>
						<option value="<?= $code ?>" <?= $params['statut'] === $code ? 'selected' : '' ?>><?= $libelle ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>Du
				<input type="date" name="du" value="<?= $escape($params['du']) ?>">
			</label>
			<label>Au
				<input type="date" name="au" value="<?= $escape($params['au']) ?>">
			</label>
			<?php if ($params['retard'] === '1'): ?><input type="hidden" name="retard" value="1"><?php endif; ?>
			<input type="hidden" name="tri" value="<?= $escape($params['tri']) ?>">
			<input type="hidden" name="ordre" value="<?= $escape($params['ordre']) ?>">
			<button type="submit">Rechercher</button>
		</form>

		<?php if ($params['retard'] === '1'): ?>
			<p class="filtre-actif">Filtre actif : commandes en retard (en cours ou validées depuis plus de <?= (int) OrderModel::JOURS_RETARD ?> jours).
				<a href="<?= $escape(Liste::url('/orders', $params, ['retard' => '', 'page' => ''])) ?>">Retirer ce filtre</a></p>
		<?php endif; ?>

		<div id="resultats" aria-live="polite">
		<p><?= (int) $total ?> commande(s), montant total : <strong><?= $prix($montant) ?></strong></p>

		<?php if ($orders === [] && $filtre): ?>
			<p class="vide">Aucun résultat ne correspond à votre recherche. <a href="/orders">Effacer la recherche et les filtres</a></p>
		<?php elseif ($orders === []): ?>
			<p class="vide">Aucune commande pour le moment. Utilisez « Nouvelle commande » pour en créer une.</p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr>
						<?= Liste::entete('/orders', $params, 'numero', 'N°') ?>
						<?= Liste::entete('/orders', $params, 'date', 'Date') ?>
						<?= Liste::entete('/orders', $params, 'client', 'Client') ?>
						<?= Liste::entete('/orders', $params, 'auteur', 'Créée par') ?>
						<?= Liste::entete('/orders', $params, 'statut', 'Statut') ?>
						<?= Liste::entete('/orders', $params, 'total', 'Total') ?>
					</tr>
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

			<?= Liste::pagination('/orders', $params, $page, $nbPages) ?>
		<?php endif; ?>
		</div>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
