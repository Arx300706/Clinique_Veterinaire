<?php
use app\models\OrderModel;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($value): string => number_format((float) $value, 0, ',', ' ') . ' Ar';
$debutAffiche = (new DateTimeImmutable($du))->format('d/m/Y');
$finAffiche = (new DateTimeImmutable($au))->format('d/m/Y');
$nbPoints = count($series);
$largeur = 840;
$hauteur = 280;
$margeGauche = 74;
$margeDroite = 20;
$margeHaut = 24;
$margeBas = 42;
$zoneLargeur = $largeur - $margeGauche - $margeDroite;
$zoneHauteur = $hauteur - $margeHaut - $margeBas;
$revenuMax = max(array_column($series, 'revenu') ?: [0]);
$revenuMax = $revenuMax > 0 ? $revenuMax : 1;
$points = [];
foreach ($series as $index => $point) {
	$x = $margeGauche + ($nbPoints > 1 ? $index * $zoneLargeur / ($nbPoints - 1) : $zoneLargeur / 2);
	$y = $margeHaut + $zoneHauteur - ((float) $point['revenu'] / $revenuMax) * $zoneHauteur;
	$points[] = round($x, 2) . ',' . round($y, 2);
}
$pointsSvg = implode(' ', $points);
$joursPourTable = $series;
$paramsCommandes = http_build_query(['du' => $du, 'au' => $au]);
$paramsPayees = http_build_query(['statut' => 'payee', 'du' => $du, 'au' => $au]);
$paramsEnCours = http_build_query(['statut' => 'en_cours', 'du' => $du, 'au' => $au]);
$paramsValidees = http_build_query(['statut' => 'validee', 'du' => $du, 'au' => $au]);
?>
<!DOCTYPE html>
<html lang="<?= \app\utils\Lang::code() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= \app\utils\Lang::e('dash.titre') ?> — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1><?= \app\utils\Lang::e('dash.titre') ?></h1>
		<p><?= \app\utils\Lang::e('dash.periode', ['du' => $debutAffiche, 'au' => $finAffiche]) ?></p>

		<?php if ($erreur !== null): ?>
			<p role="alert"><?= $escape($erreur) ?></p>
		<?php endif; ?>

		<form class="filtres" method="get" action="/dashboard">
			<label for="du"><?= \app\utils\Lang::e('dash.du') ?>
				<input id="du" name="du" type="date" value="<?= $escape($du) ?>" required>
			</label>
			<label for="au"><?= \app\utils\Lang::e('dash.au') ?>
				<input id="au" name="au" type="date" value="<?= $escape($au) ?>" required>
			</label>
			<button type="submit"><?= \app\utils\Lang::e('dash.afficher') ?></button>
			<a class="bouton secondaire" href="/dashboard"><?= \app\utils\Lang::e('dash.defaut') ?></a>
		</form>

		<section class="alertes" aria-labelledby="alertes-title">
			<h2 id="alertes-title"><?= \app\utils\Lang::e('dash.alertes') ?></h2>
			<p><?= \app\utils\Lang::e('dash.alertes_note') ?></p>
			<?php $stock = $alertes['stock']; $retard = $alertes['retard']; ?>
			<?php if ($stock['total'] === 0 && $retard['total'] === 0): ?>
				<p class="alerte-ok" role="status"><span aria-hidden="true">✔</span> <?= \app\utils\Lang::e('dash.aucune_alerte') ?></p>
			<?php endif; ?>

			<?php if ($stock['total'] > 0): ?>
				<article class="alerte">
					<h3><span aria-hidden="true">📦</span> <?= \app\utils\Lang::e('dash.stock_titre', ['n' => (int) $stock['total']]) ?></h3>
					<p><?= \app\utils\Lang::e('dash.stock_regle', ['seuil' => \app\models\ProductModel::SEUIL_STOCK_BAS]) ?></p>
					<ul>
						<?php foreach ($stock['lignes'] as $p): ?>
							<li><a href="/products/<?= (int) $p['id_product'] ?>"><?= $escape($p['nom']) ?></a><?= \app\utils\Lang::e('dash.stock_ligne', ['n' => (int) $p['stock']]) ?></li>
						<?php endforeach; ?>
					</ul>
					<a href="/products?stock_bas=1"><?= \app\utils\Lang::e('dash.stock_voir', ['n' => (int) $stock['total']]) ?></a>
				</article>
			<?php endif; ?>

			<?php if ($retard['total'] > 0): ?>
				<article class="alerte">
					<h3><span aria-hidden="true">⏰</span> <?= \app\utils\Lang::e('dash.retard_titre', ['n' => (int) $retard['total']]) ?></h3>
					<p><?= \app\utils\Lang::e('dash.retard_regle', ['jours' => OrderModel::JOURS_RETARD]) ?></p>
					<ul>
						<?php foreach ($retard['lignes'] as $o): ?>
							<li><a href="/orders/<?= (int) $o['id_order'] ?>"><?= \app\utils\Lang::e('dash.retard_ligne', ['n' => (int) $o['id_order']]) ?></a>,
								<?= $escape($o['client_prenom'] . ' ' . $o['client_nom']) ?> :
								<?= \app\utils\Lang::e('dash.retard_depuis', ['statut' => mb_strtolower(\app\utils\Lang::t('statut.' . $o['statut'])), 'date' => (new DateTimeImmutable($o['date']))->format('d/m/Y')]) ?></li>
						<?php endforeach; ?>
					</ul>
					<a href="/orders?retard=1"><?= \app\utils\Lang::e('dash.retard_voir', ['n' => (int) $retard['total']]) ?></a>
				</article>
			<?php endif; ?>
		</section>

		<section class="indicateurs" aria-label="<?= \app\utils\Lang::e('dash.indicateurs') ?>">
			<article class="indicateur">
				<h2><?= \app\utils\Lang::e('dash.aujourdhui') ?></h2>
				<p class="valeur"><?= (int) $summary['commandes_aujourdhui'] ?></p>
				<p><?= \app\utils\Lang::e('dash.tous_statuts') ?></p>
			</article>
			<article class="indicateur">
				<h2><?= \app\utils\Lang::e('dash.ca') ?></h2>
				<p class="valeur"><?= $prix($summary['chiffre_affaires']) ?></p>
				<p><?= \app\utils\Lang::e('dash.ca_note') ?></p>
				<a href="/orders?<?= $escape($paramsPayees) ?>"><?= \app\utils\Lang::e('dash.ca_voir') ?></a>
			</article>
			<article class="indicateur">
				<h2><?= \app\utils\Lang::e('dash.attente') ?></h2>
				<p class="valeur"><?= (int) $summary['commandes_en_attente'] ?></p>
				<p><?= \app\utils\Lang::e('dash.attente_note') ?></p>
				<a href="/orders?<?= $escape($paramsEnCours) ?>"><?= \app\utils\Lang::e('dash.voir_en_cours') ?></a> —
				<a href="/orders?<?= $escape($paramsValidees) ?>"><?= \app\utils\Lang::e('dash.voir_validees') ?></a>
			</article>
			<article class="indicateur">
				<h2><?= \app\utils\Lang::e('dash.periode_cmd') ?></h2>
				<p class="valeur"><?= (int) $summary['commandes'] ?></p>
				<p><?= \app\utils\Lang::e('dash.tous_statuts') ?></p>
				<a href="/orders?<?= $escape($paramsCommandes) ?>"><?= \app\utils\Lang::e('dash.comparer') ?></a>
			</article>
		</section>

		<section aria-labelledby="graphique-title">
			<h2 id="graphique-title"><?= \app\utils\Lang::e('dash.graphique') ?></h2>
			<p><?= \app\utils\Lang::e('dash.graphique_note') ?></p>
			<?php if ((float) $summary['chiffre_affaires'] === 0.0): ?>
				<p class="vide"><?= \app\utils\Lang::e('dash.graphique_vide') ?></p>
			<?php endif; ?>
			<div class="graphique">
				<svg viewBox="0 0 <?= $largeur ?> <?= $hauteur ?>" role="img" aria-labelledby="graphique-title graphique-description">
					<desc id="graphique-description"><?= \app\utils\Lang::e('dash.graphique_desc', ['du' => $debutAffiche, 'au' => $finAffiche, 'total' => $prix($summary['chiffre_affaires'])]) ?></desc>
					<?php for ($graduation = 0; $graduation <= 4; $graduation++): ?>
						<?php
						$yGraduation = $margeHaut + $graduation * $zoneHauteur / 4;
						$valeurGraduation = $revenuMax * (4 - $graduation) / 4;
						?>
						<line x1="<?= $margeGauche ?>" y1="<?= round($yGraduation, 2) ?>" x2="<?= $largeur - $margeDroite ?>" y2="<?= round($yGraduation, 2) ?>" class="graphique-grille" />
						<text x="<?= $margeGauche - 8 ?>" y="<?= round($yGraduation + 5, 2) ?>" text-anchor="end" class="graphique-texte"><?= $escape(number_format($valeurGraduation, 0, ',', ' ')) ?></text>
					<?php endfor; ?>
					<?php if ($nbPoints > 1): ?>
						<polyline points="<?= $escape($pointsSvg) ?>" class="graphique-courbe" />
					<?php endif; ?>
					<?php if ($nbPoints === 1): ?>
						<circle cx="<?= $margeGauche + $zoneLargeur / 2 ?>" cy="<?= $margeHaut + $zoneHauteur - ((float) $series[0]['revenu'] / $revenuMax) * $zoneHauteur ?>" r="5" class="graphique-point" />
					<?php endif; ?>
					<?php // Survol : une bande par jour, plus large que le point, avec la date et le montant ?>
					<?php $pas = $nbPoints > 1 ? $zoneLargeur / ($nbPoints - 1) : $zoneLargeur; ?>
					<?php foreach ($series as $index => $point): ?>
						<?php $x = $margeGauche + ($nbPoints > 1 ? $index * $pas : $zoneLargeur / 2); ?>
						<g class="graphique-jour">
							<title><?= $escape((new DateTimeImmutable($point['date']))->format('d/m/Y') . ' : ' . $prix($point['revenu'])) ?></title>
							<rect x="<?= round($x - $pas / 2, 2) ?>" y="<?= $margeHaut ?>" width="<?= round($pas, 2) ?>" height="<?= $zoneHauteur ?>" fill="transparent" />
							<circle cx="<?= round($x, 2) ?>" cy="<?= round($margeHaut + $zoneHauteur - ((float) $point['revenu'] / $revenuMax) * $zoneHauteur, 2) ?>" r="4" class="graphique-point<?= (float) $point['revenu'] > 0 ? '' : ' vide-jour' ?>" />
						</g>
					<?php endforeach; ?>
					<text x="<?= $margeGauche ?>" y="<?= $hauteur - 10 ?>" class="graphique-texte"><?= $escape((new DateTimeImmutable($du))->format('d/m/Y')) ?></text>
					<text x="<?= $largeur - $margeDroite ?>" y="<?= $hauteur - 10 ?>" text-anchor="end" class="graphique-texte"><?= $escape((new DateTimeImmutable($au))->format('d/m/Y')) ?></text>
				</svg>
			</div>

			<details>
				<summary><?= \app\utils\Lang::e('dash.jour_par_jour') ?></summary>
				<div class="tableau">
					<table>
						<thead><tr><th scope="col"><?= \app\utils\Lang::e('dash.col_date') ?></th><th scope="col"><?= \app\utils\Lang::e('dash.col_ca') ?></th></tr></thead>
						<tbody>
							<?php foreach ($joursPourTable as $jour): ?>
								<tr><td><?= $escape((new DateTimeImmutable($jour['date']))->format('d/m/Y')) ?></td><td><?= $prix($jour['revenu']) ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		</section>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
