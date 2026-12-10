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
	<title>Commande — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1><?= $order === null ? 'Nouvelle commande' : 'Modifier la commande n° ' . (int) $order['id_order'] ?></h1>

		<?php if ($errors !== []): ?>
			<p role="alert">Le formulaire contient des erreurs. <?= $escape(implode(' ', $errors)) ?></p>
		<?php endif; ?>

		<form method="post" action="<?= $order === null ? '/orders/create' : '/orders/' . (int) $order['id_order'] . '/edit' ?>">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">

			<?php if ($order === null): ?>
				<p>
					<label for="id_customer">Client (obligatoire)</label><br>
					<select id="id_customer" name="id_customer" required <?= isset($errors['id_customer']) ? 'aria-invalid="true"' : '' ?>>
						<option value="">— Choisir —</option>
						<?php foreach ($clients as $c): ?>
							<option value="<?= (int) $c['id_customer'] ?>" <?= $client === (string) $c['id_customer'] ? 'selected' : '' ?>><?= $escape($c['nom'] . ' ' . $c['prenom']) ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php else: ?>
				<p>Client : <strong><?= $escape($order['client_prenom'] . ' ' . $order['client_nom']) ?></strong></p>
			<?php endif; ?>

			<p>Une ligne sans produit est ignorée. Pour retirer une ligne, choisissez « — Aucun — ».</p>
			<div id="lignes">
				<?php foreach ($rows as $i => $row): ?>
					<fieldset class="ligne">
						<legend>Ligne</legend>
						<label>Produit ou soin
							<select name="produit[]">
								<option value="">— Aucun —</option>
								<?php foreach ($produits as $p): ?>
									<option value="<?= (int) $p['id_product'] ?>" <?= $row['produit'] === (string) $p['id_product'] ? 'selected' : '' ?>><?= $escape($p['nom']) ?> (<?= $prix($p['prix']) ?>)</option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>Quantité
							<input name="quantite[]" type="number" min="1" max="9999" step="1" value="<?= $escape($row['quantite']) ?>">
						</label>
					</fieldset>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="secondaire" id="ajouter-ligne">Ajouter une ligne</button></p>
			<?php if ($order !== null): ?>
				<p>Les produits déjà présents gardent leur prix d’origine.</p>
			<?php endif; ?>

			<button type="submit">Enregistrer</button>
			<a href="<?= $order === null ? '/orders' : '/orders/' . (int) $order['id_order'] ?>">Annuler</a>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
