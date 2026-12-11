<?php
use app\models\OrderModel;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
$erreur = static fn (string $nom): string => isset($errors[$nom])
	? '<br><strong id="erreur-' . $nom . '">Erreur : ' . $escape($errors[$nom]) . '</strong>' : '';
$ariane = ['Commandes' => \app\utils\Liste::derniere('/orders')]
	+ ($order === null
		? ['Nouvelle commande' => null]
		: ['Commande n° ' . (int) $order['id_order'] => '/orders/' . (int) $order['id_order'], 'Modifier' => null]);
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
					<select id="id_customer" name="id_customer" required <?= isset($errors['id_customer']) ? 'aria-invalid="true" aria-describedby="erreur-id_customer"' : '' ?>>
						<option value="">— Choisir —</option>
						<?php foreach ($clients as $c): ?>
							<option value="<?= (int) $c['id_customer'] ?>" <?= $client === (string) $c['id_customer'] ? 'selected' : '' ?>><?= $escape($c['nom'] . ' ' . $c['prenom']) ?></option>
						<?php endforeach; ?>
					</select>
					<?= $erreur('id_customer') ?>
				</p>
			<?php else: ?>
				<p>Client : <strong><?= $escape($order['client_prenom'] . ' ' . $order['client_nom']) ?></strong></p>
			<?php endif; ?>

			<p>Une ligne sans produit est ignorée. Pour retirer une ligne, choisissez « — Aucun — ».</p>
			<div id="lignes">
				<?php foreach ($rows as $i => $row): ?>
					<fieldset class="ligne">
						<legend>Ligne</legend>
						<label for="produit-<?= $i ?>">Produit ou soin</label>
						<select id="produit-<?= $i ?>" name="produit[]" <?= isset($errors['produit_' . $i]) ? 'aria-invalid="true" aria-describedby="erreur-produit-' . $i . '"' : '' ?>>
								<option value="">— Aucun —</option>
								<?php foreach ($produits as $p): ?>
									<option value="<?= (int) $p['id_product'] ?>" <?= $row['produit'] === (string) $p['id_product'] ? 'selected' : '' ?>><?= $escape($p['nom']) ?> (<?= $prix($p['prix']) ?>)</option>
								<?php endforeach; ?>
						</select>
						<?= $erreur('produit_' . $i) ?>
						<label for="quantite-<?= $i ?>">Quantité</label>
						<input id="quantite-<?= $i ?>" name="quantite[]" type="number" min="1" max="9999" step="1" value="<?= $escape($row['quantite']) ?>"
							<?= isset($errors['quantite_' . $i]) ? 'aria-invalid="true" aria-describedby="erreur-quantite-' . $i . '"' : '' ?>>
						<?= $erreur('quantite_' . $i) ?>
					</fieldset>
				<?php endforeach; ?>
			</div>
			<?= $erreur('lignes') ?>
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
