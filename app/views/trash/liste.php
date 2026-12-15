<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Corbeille — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Corbeille</h1>
		<p>Les éléments supprimés ne figurent plus dans les listes. Ici, ils peuvent être effacés pour de bon.</p>

		<?php foreach ($groupes as $type => $groupe): ?>
			<h2><?= $escape($groupe['titre']) ?></h2>
			<?php if ($groupe['lignes'] === []): ?>
				<p class="vide">Rien dans la corbeille. Les éléments supprimés apparaîtront ici.</p>
			<?php else: ?>
				<div class="tableau">
				<table>
					<thead>
						<tr><th scope="col">Élément</th><th scope="col">Supprimé le</th><th scope="col">Action</th></tr>
					</thead>
					<tbody>
						<?php foreach ($groupe['lignes'] as $ligne): ?>
							<tr>
								<td><?= $escape($ligne['libelle']) ?></td>
								<td><?= $escape($ligne['deleted_at']) ?></td>
								<td>
									<?php if ($ligne['blocageRestauration'] === null): ?>
										<form method="post" action="/trash/<?= $type ?>/<?= (int) $ligne['id'] ?>/restore">
											<input type="hidden" name="jeton" value="<?= $escape($jetonRestore) ?>">
											<button type="submit">Restaurer</button>
										</form>
									<?php else: ?>
										<?= $escape($ligne['blocageRestauration']) ?>
									<?php endif; ?>
									<?php if (\app\utils\Auth::aLeRole($utilisateur, 'administrateur')): ?>
										<?php if ($ligne['blocage'] === null): ?>
											<a href="/trash/<?= $type ?>/<?= (int) $ligne['id'] ?>/delete">Supprimer définitivement</a>
										<?php else: ?>
											Conservé : <?= $escape($ligne['blocage']) ?>
										<?php endif; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
