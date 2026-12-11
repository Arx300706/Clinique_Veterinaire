<?php
use app\utils\Liste;
$customers = $customers ?? [];
$escape = static fn ($value): string => htmlspecialchars(
	(string) ($value ?? ''),
	ENT_QUOTES | ENT_SUBSTITUTE,
	'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Clients — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Liste des clients</h1>
		<?php if (!empty($message)): ?>
			<p role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<strong><?= $message['type'] === 'erreur' ? 'Erreur' : 'Succès' ?> :</strong> <?= $escape($message['texte']) ?>
			</p>
		<?php endif; ?>

		<p><a class="bouton" href="/customers/create">Nouveau client</a></p>
		<form class="filtres" method="get" action="/customers" role="search">
			<label>Recherche
				<input type="search" name="q" maxlength="100" value="<?= $escape($params['q']) ?>" placeholder="Nom, e-mail, téléphone…">
			</label>
			<input type="hidden" name="tri" value="<?= $escape($params['tri']) ?>">
			<input type="hidden" name="ordre" value="<?= $escape($params['ordre']) ?>">
			<button type="submit">Rechercher</button>
		</form>

		<div id="resultats" aria-live="polite">
		<p><?= (int) $total ?> client(s)</p>

		<?php if ($customers === [] && $filtre): ?>
			<p class="vide">Aucun résultat ne correspond à votre recherche. <a href="/customers">Effacer la recherche et les filtres</a></p>
		<?php elseif ($customers === []): ?>
			<p class="vide">Aucun client à afficher pour le moment. Utilisez « Nouveau client » pour en ajouter un.</p>
		<?php else: ?>
			<div class="tableau">
			<table>
				<thead>
					<tr>
						<?= Liste::entete('/customers', $params, 'nom', 'Nom') ?>
						<?= Liste::entete('/customers', $params, 'prenom', 'Prénom') ?>
						<?= Liste::entete('/customers', $params, 'email', 'E-mail') ?>
						<?= Liste::entete('/customers', $params, 'telephone', 'Téléphone') ?>
						<?= Liste::entete('/customers', $params, 'adresse', 'Adresse') ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($customers as $customer): ?>
						<tr>
							<td><a href="/customers/<?= (int) $customer['id_customer'] ?>"><?= $escape($customer['nom']) ?></a></td>
							<td><?= $escape($customer['prenom']) ?></td>
							<td><?= $escape($customer['email'] ?? '—') ?></td>
							<td><?= $escape($customer['telephone']) ?></td>
							<td><?= $escape($customer['adresse'] ?? '—') ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?= Liste::pagination('/customers', $params, $page, $nbPages) ?>
		<?php endif; ?>
		</div>

		<p><a href="/">Retour à l’accueil</a></p>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
