<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Fiche produit — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1><?= $escape($product['nom']) ?></h1>
		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<strong><?= $message['type'] === 'erreur' ? 'Erreur' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?>
			</p>
		<?php endif; ?>

		<?php if (\app\utils\Auth::aLeRole($utilisateur ?? null, 'gestionnaire')): ?>
			<p><a class="bouton" href="/products/<?= (int) $product['id_product'] ?>/edit">Modifier</a>
				<a class="bouton danger" href="/products/<?= (int) $product['id_product'] ?>/delete">Supprimer</a></p>
		<?php endif; ?>

		<dl>
			<dt>Catégorie</dt>
			<dd><?= $escape($product['categorie']) ?></dd>
			<dt>Prix</dt>
			<dd><?= $prix($product['prix']) ?></dd>
			<dt>Stock</dt>
			<dd><?= $escape($product['stock'] ?? 'Sans objet (acte)') ?></dd>
			<dt>Description</dt>
			<dd><?= $escape($product['description'] ?? '—') ?></dd>
		</dl>

		<p><a href="/products">Retour à la liste des produits</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
