<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$titre = $id === null ? 'Nouveau produit' : 'Modifier le produit';
$action = $id === null ? '/products/create' : '/products/' . (int) $id . '/edit';
$retour = $id === null ? '/products' : '/products/' . (int) $id;
$invalide = static fn (string $nom): string => isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '';
$erreur = static fn (string $nom): string => isset($errors[$nom])
	? '<br><strong id="erreur-' . $nom . '">Erreur : ' . $escape($errors[$nom]) . '</strong>' : '';
$ariane = ['Produits et soins' => \app\utils\Liste::derniere('/products')]
	+ ($id === null ? [] : ['Fiche' => '/products/' . (int) $id])
	+ [$titre => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $titre ?> — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1><?= $titre ?></h1>

		<?php if ($errors !== []): ?>
			<p role="alert">Le formulaire contient des erreurs. Corrigez les champs signalés.</p>
		<?php endif; ?>

		<form method="post" action="<?= $action ?>">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">

			<p>
				<label for="nom">Nom (obligatoire)</label><br>
				<input id="nom" name="nom" type="text" maxlength="150" required value="<?= $escape($data['nom']) ?>" <?= $invalide('nom') ?>>
				<?= $erreur('nom') ?>
			</p>
			<p>
				<label for="id_categorie">Catégorie (obligatoire)</label><br>
				<select id="id_categorie" name="id_categorie" required <?= $invalide('id_categorie') ?>>
					<option value="">— Choisir —</option>
					<?php foreach ($categories as $categorie): ?>
						<option value="<?= (int) $categorie['id_category'] ?>" <?= $data['id_categorie'] === (string) $categorie['id_category'] ? 'selected' : '' ?>><?= $escape($categorie['nom']) ?></option>
					<?php endforeach; ?>
				</select>
				<?= $erreur('id_categorie') ?>
			</p>
			<p>
				<label for="prix">Prix en Ariary (obligatoire)</label><br>
				<input id="prix" name="prix" type="text" inputmode="decimal" maxlength="12" required value="<?= $escape($data['prix']) ?>" <?= $invalide('prix') ?>>
				<?= $erreur('prix') ?>
			</p>
			<p>
				<label for="stock">Stock (laisser vide pour un acte)</label><br>
				<input id="stock" name="stock" type="text" inputmode="numeric" maxlength="6" value="<?= $escape($data['stock']) ?>" <?= $invalide('stock') ?>>
				<?= $erreur('stock') ?>
			</p>
			<p>
				<label for="description">Description</label><br>
				<textarea id="description" name="description" rows="3" maxlength="500" <?= $invalide('description') ?>><?= $escape($data['description']) ?></textarea>
				<?= $erreur('description') ?>
			</p>

			<button type="submit">Enregistrer</button>
			<a href="<?= $retour ?>">Annuler</a>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
