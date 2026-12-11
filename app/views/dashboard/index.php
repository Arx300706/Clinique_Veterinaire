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
$paramsLivrees = http_build_query(['statut' => 'delivered', 'du' => $du, 'au' => $au]);
$paramsBrouillons = http_build_query(['statut' => 'draft', 'du' => $du, 'au' => $au]);
$paramsValidees = http_build_query(['statut' => 'validated', 'du' => $du, 'au' => $au]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Tableau de bord — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Tableau de bord</h1>
		<p>Période analysée : du <?= $escape($debutAffiche) ?> au <?= $escape($finAffiche) ?>.</p>

		<?php if ($erreur !== null): ?>
			<p role="alert"><?= $escape($erreur) ?></p>
		<?php endif; ?>

		<form class="filtres" method="get" action="/dashboard">
			<label for="du">Du
				<input id="du" name="du" type="date" value="<?= $escape($du) ?>" required>
			</label>
			<label for="au">Au
				<input id="au" name="au" type="date" value="<?= $escape($au) ?>" required>
			</label>
			<button type="submit">Afficher la période</button>
			<a class="bouton secondaire" href="/dashboard">Période par défaut</a>
		</form>

		<section class="indicateurs" aria-label="Indicateurs de la période">
			<article class="indicateur">
				<h2>Commandes aujourd’hui</h2>
				<p class="valeur"><?= (int) $summary['commandes_aujourdhui'] ?></p>
				<p>Tous statuts, hors commandes supprimées.</p>
			</article>
			<article class="indicateur">
				<h2>Chiffre d’affaires</h2>
				<p class="valeur"><?= $prix($summary['chiffre_affaires']) ?></p>
				<p>Commandes livrées sur la période.</p>
				<a href="/orders?<?= $escape($paramsLivrees) ?>">Voir ces commandes livrées</a>
			</article>
			<article class="indicateur">
				<h2>Commandes en attente</h2>
				<p class="valeur"><?= (int) $summary['commandes_en_attente'] ?></p>
				<p>Brouillons et commandes validées, sur la période.</p>
				<a href="/orders?<?= $escape($paramsBrouillons) ?>">Voir les brouillons</a> —
				<a href="/orders?<?= $escape($paramsValidees) ?>">Voir les validées</a>
			</article>
			<article class="indicateur">
				<h2>Commandes de la période</h2>
				<p class="valeur"><?= (int) $summary['commandes'] ?></p>
				<p>Tous statuts, hors commandes supprimées.</p>
				<a href="/orders?<?= $escape($paramsCommandes) ?>">Comparer avec la liste</a>
			</article>
		</section>

		<section aria-labelledby="graphique-title">
			<h2 id="graphique-title">Évolution du chiffre d’affaires livré</h2>
			<p>Chaque point correspond au total des commandes livrées ce jour-là. Les jours sans vente restent à zéro.</p>
			<?php if ((float) $summary['chiffre_affaires'] === 0.0): ?>
				<p class="vide">Aucune commande livrée sur cette période. Choisissez d’autres dates ci-dessus.</p>
			<?php endif; ?>
			<div class="graphique">
				<svg viewBox="0 0 <?= $largeur ?> <?= $hauteur ?>" role="img" aria-labelledby="graphique-title graphique-description">
					<desc id="graphique-description">Courbe du chiffre d’affaires des commandes livrées du <?= $escape($debutAffiche) ?> au <?= $escape($finAffiche) ?>. Total : <?= $escape($prix($summary['chiffre_affaires'])) ?>.</desc>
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
				<summary>Voir les montants jour par jour</summary>
				<div class="tableau">
					<table>
						<thead><tr><th scope="col">Date</th><th scope="col">Chiffre d’affaires livré</th></tr></thead>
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
