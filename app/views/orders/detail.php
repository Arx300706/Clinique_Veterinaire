<?php
use app\models\OrderModel;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
$ariane = ['Commandes' => \app\utils\Liste::derniere('/orders'), 'Commande n° ' . (int) $order['id_order'] => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Commande — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Commande n° <?= (int) $order['id_order'] ?></h1>
		<dl>
			<dt>Client</dt>
			<dd><?= $escape($order['client_prenom'] . ' ' . $order['client_nom']) ?></dd>
			<dt>Date</dt>
			<dd><?= $escape($order['date']) ?></dd>
			<dt>Créée par</dt>
			<dd><?= $escape($order['auteur']) ?></dd>
			<dt>Statut</dt>
			<dd><?= $escape(OrderModel::STATUTS[$order['statut']] ?? $order['statut']) ?></dd>
		</dl>

		<h2>Lignes</h2>
		<div class="tableau">
		<table>
			<thead>
				<tr><th scope="col">Produit ou soin</th><th scope="col">Quantité</th><th scope="col">Prix unitaire</th><th scope="col">Montant</th></tr>
			</thead>
			<tbody>
				<?php foreach ($lines as $line): ?>
					<tr>
						<td><?= $escape($line['nom']) ?></td>
						<td><?= (int) $line['quantite'] ?></td>
						<td><?= $prix($line['prix_unitaire']) ?></td>
						<td><?= $prix($line['quantite'] * $line['prix_unitaire']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr><th scope="row" colspan="3">Total</th><td><strong><?= $prix($order['total']) ?></strong></td></tr>
			</tfoot>
		</table>
		</div>

		<h2>Historique des statuts</h2>
		<?php if ($historique === []): ?>
			<p>Aucun changement de statut enregistré depuis l’activation de l’historique.</p>
		<?php else: ?>
			<ol>
				<?php foreach ($historique as $changement): ?>
					<li><?= $escape($changement['changed_at']) ?> —
						<?= $escape(OrderModel::STATUTS[$changement['ancien_statut']] ?? $changement['ancien_statut']) ?>
						→ <?= $escape(OrderModel::STATUTS[$changement['nouveau_statut']] ?? $changement['nouveau_statut']) ?>
						par <?= $escape($changement['nom']) ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>

		<?php if ($peutModifier): ?>
			<p><a class="bouton" href="/orders/<?= (int) $order['id_order'] ?>/edit">Modifier les lignes</a></p>
		<?php endif; ?>
		<?php if ($suivant !== null): ?>
			<form method="post" action="/orders/<?= (int) $order['id_order'] ?>/status">
				<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
				<input type="hidden" name="statut" value="<?= $escape($suivant) ?>">
				<p><button type="submit"><?= $suivant === 'validee' ? 'Valider la commande' : 'Marquer comme payée' ?></button></p>
			</form>
		<?php endif; ?>
		<?php if ($peutAnnuler): ?>
			<p><a class="bouton danger" href="/orders/<?= (int) $order['id_order'] ?>/cancel">Annuler la commande</a></p>
		<?php endif; ?>

		<?php if ($peutSupprimer): ?>
			<p><a class="bouton danger" href="/orders/<?= (int) $order['id_order'] ?>/delete">Supprimer la commande</a></p>
		<?php endif; ?>

		<p><a href="<?= $escape(\app\utils\Liste::derniere('/orders')) ?>">Retour à la liste des commandes</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
