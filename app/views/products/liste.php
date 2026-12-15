<?php
use app\utils\Liste;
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
		<?php if (\app\utils\Auth::aLeRole($utilisateur ?? null, 'gestionnaire')): ?>
			<p><a class="bouton" href="/products/create">Nouveau produit</a></p>
		<?php endif; ?>
		<form class="filtres" method="get" action="/products" role="search">
			<label>Recherche
				<input type="search" name="q" maxlength="100" value="<?= $escape($params['q']) ?>" placeholder="Nom ou description">
			</label>
			<label>Catégorie
				<select name="categorie">
					<option value="">Toutes</option>
					<?php foreach ($categories as $c): ?>
						<option value="<?= (int) $c['id_category'] ?>" <?= $params['categorie'] === (string) $c['id_category'] ? 'selected' : '' ?>><?= $escape($c['nom']) ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php if ($params['stock_bas'] === '1'): ?><input type="hidden" name="stock_bas" value="1"><?php endif; ?>
			<input type="hidden" name="tri" value="<?= $escape($params['tri']) ?>">
			<input type="hidden" name="ordre" value="<?= $escape($params['ordre']) ?>">
			<button type="submit">Rechercher</button>
		</form>

		<?php if ($params['stock_bas'] === '1'): ?>
			<p class="filtre-actif">Filtre actif : produits en stock bas (<?= (int) \app\models\ProductModel::SEUIL_STOCK_BAS ?> unités ou moins).
				<a href="<?= $escape(Liste::url('/products', $params, ['stock_bas' => '', 'page' => ''])) ?>">Retirer ce filtre</a></p>
		<?php endif; ?>

		<div id="resultats" aria-live="polite">
		<p><?= (int) $total ?> produit(s)</p>

		<?php if ($products === [] && $filtre): ?>
			<p class="vide">Aucun résultat ne correspond à votre recherche. <a href="/products">Effacer la recherche et les filtres</a></p>
		<?php elseif ($products === []): ?>
			<p class="vide">Aucun produit à afficher pour le moment.
				<?= \app\utils\Auth::aLeRole($utilisateur ?? null, 'gestionnaire') ? 'Utilisez « Nouveau produit » pour en ajouter un.' : 'Demandez à un gestionnaire d’en ajouter.' ?></p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr>
						<?= Liste::entete('/products', $params, 'nom', 'Nom') ?>
						<?= Liste::entete('/products', $params, 'categorie', 'Catégorie') ?>
						<?= Liste::entete('/products', $params, 'prix', 'Prix') ?>
						<?= Liste::entete('/products', $params, 'stock', 'Stock') ?>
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

			<?= Liste::pagination('/products', $params, $page, $nbPages) ?>
		<?php endif; ?>
		</div>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
