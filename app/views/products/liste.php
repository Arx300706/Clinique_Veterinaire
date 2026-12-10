<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Produits et soins — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Produits et soins</h1>
		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<strong><?= $message['type'] === 'erreur' ? 'Erreur' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?>
			</p>
		<?php endif; ?>

		<?php if (\app\utils\Auth::aLeRole($utilisateur ?? null, 'gestionnaire')): ?>
			<p><a class="bouton" href="/products/create">Nouveau produit</a></p>
		<?php endif; ?>
		<p><?= (int) $total ?> produit(s)</p>

		<?php if ($products === []): ?>
			<p class="vide">Aucun produit à afficher pour le moment.</p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr>
						<th scope="col">Nom</th>
						<th scope="col">Catégorie</th>
						<th scope="col">Prix</th>
						<th scope="col">Stock</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($products as $product): ?>
						<tr>
							<td><a href="/products/<?= (int) $product['id_product'] ?>"><?= $escape($product['nom']) ?></a></td>
							<td><?= $escape($product['categorie']) ?></td>
							<td><?= $prix($product['prix']) ?></td>
							<td><?= $escape($product['stock'] ?? '—') ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<nav aria-label="Pagination">
				<?php if ($page > 1): ?>
					<a href="/products?page=<?= $page - 1 ?>">Précédent</a>
				<?php endif; ?>
				<span>Page <?= (int) $page ?> sur <?= (int) $nbPages ?></span>
				<?php if ($page < $nbPages): ?>
					<a href="/products?page=<?= $page + 1 ?>">Suivant</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
