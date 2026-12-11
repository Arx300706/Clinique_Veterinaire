<?php
$escape = static fn ($value): string => htmlspecialchars(
	(string) ($value ?? ''),
	ENT_QUOTES | ENT_SUBSTITUTE,
	'UTF-8'
);
$titre = $id === null ? 'Nouveau client' : 'Modifier le client';
$action = $id === null ? '/customers/create' : '/customers/' . (int) $id . '/edit';
$retour = $id === null ? '/customers' : '/customers/' . (int) $id;
// nom du champ => [libellé, type HTML, obligatoire, longueur maximale]
$champs = [
	'nom' => ['Nom', 'text', true, 100],
	'prenom' => ['Prénom', 'text', true, 100],
	'telephone' => ['Téléphone', 'tel', true, 20],
	'email' => ['E-mail', 'email', false, 150],
	'adresse' => ['Adresse', 'text', false, 255],
];
$ariane = ['Clients' => \app\utils\Liste::derniere('/customers')]
	+ ($id === null ? [] : [$data['prenom'] . ' ' . $data['nom'] => '/customers/' . (int) $id])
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

			<?php foreach ($champs as $nom => [$libelle, $type, $obligatoire, $max]): ?>
				<p>
					<label for="<?= $nom ?>"><?= $libelle ?><?= $obligatoire ? ' (obligatoire)' : '' ?></label><br>
					<input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>" maxlength="<?= $max ?>"
						value="<?= $escape($data[$nom]) ?>"
						<?= $obligatoire ? 'required' : '' ?>
						<?= isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '' ?>>
					<?php if (isset($errors[$nom])): ?>
						<br><strong id="erreur-<?= $nom ?>">Erreur : <?= $escape($errors[$nom]) ?></strong>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>

			<button type="submit">Enregistrer</button>
			<a href="<?= $retour ?>">Annuler</a>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
