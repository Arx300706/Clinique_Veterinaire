<?php
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$invalide = static fn (string $nom): string => isset($errors[$nom]) ? 'aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '';
$erreur = static fn (string $nom): string => isset($errors[$nom])
	? '<br><strong id="erreur-' . $nom . '">' . \app\utils\Lang::e('profil.erreur_champ') . ' ' . $escape($errors[$nom]) . '</strong>' : '';
$ariane = [\app\utils\Lang::t('profil.titre') => null];
?>
<!DOCTYPE html>
<html lang="<?= \app\utils\Lang::code() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= \app\utils\Lang::e('profil.titre') ?> — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main class="etroit">
		<h1><?= \app\utils\Lang::e('profil.titre') ?></h1>
		<?php if ($errors !== []): ?>
			<p role="alert"><?= \app\utils\Lang::e('profil.erreurs') ?></p>
		<?php endif; ?>

		<p><?= \app\utils\Lang::e('profil.role') ?> <strong><?= \app\utils\Lang::e('role.' . $role) ?></strong> <?= \app\utils\Lang::e('profil.role_note') ?></p>

		<h2><?= \app\utils\Lang::e('profil.infos') ?></h2>
		<form method="post" action="/profile">
			<input type="hidden" name="jeton" value="<?= $escape($jetonProfil) ?>">
			<p>
				<label for="nom"><?= \app\utils\Lang::e('profil.nom') ?></label><br>
				<input id="nom" name="nom" type="text" maxlength="100" required autocomplete="name" value="<?= $escape($data['nom']) ?>" <?= $invalide('nom') ?>>
				<?= $erreur('nom') ?>
			</p>
			<p>
				<label for="email"><?= \app\utils\Lang::e('profil.email') ?></label><br>
				<input id="email" name="email" type="email" maxlength="254" required autocomplete="username" value="<?= $escape($data['email']) ?>" <?= $invalide('email') ?>>
				<?= $erreur('email') ?>
			</p>
			<p>
				<label for="mot_de_passe_actuel"><?= \app\utils\Lang::e('profil.mdp_actuel') ?></label><br>
				<input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" <?= $invalide('mot_de_passe_actuel') ?>>
				<?= $erreur('mot_de_passe_actuel') ?>
			</p>
			<button type="submit"><?= \app\utils\Lang::e('profil.enregistrer') ?></button>
		</form>

		<h2><?= \app\utils\Lang::e('profil.mdp_titre') ?></h2>
		<form method="post" action="/profile/password">
			<input type="hidden" name="jeton" value="<?= $escape($jetonMotDePasse) ?>">
			<p>
				<label for="ancien"><?= \app\utils\Lang::e('profil.ancien') ?></label><br>
				<input id="ancien" name="ancien" type="password" required autocomplete="current-password" <?= $invalide('ancien') ?>>
				<?= $erreur('ancien') ?>
			</p>
			<p>
				<label for="nouveau"><?= \app\utils\Lang::e('profil.nouveau') ?></label><br>
				<input id="nouveau" name="nouveau" type="password" minlength="8" maxlength="72" required autocomplete="new-password" <?= $invalide('nouveau') ?>>
				<?= $erreur('nouveau') ?>
			</p>
			<p>
				<label for="confirmation"><?= \app\utils\Lang::e('profil.confirmation') ?></label><br>
				<input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" <?= $invalide('confirmation') ?>>
				<?= $erreur('confirmation') ?>
			</p>
			<button type="submit"><?= \app\utils\Lang::e('profil.changer_mdp') ?></button>
		</form>

		<h2><?= \app\utils\Lang::e('prefs.titre') ?></h2>
		<form method="post" action="/profile/preferences">
			<input type="hidden" name="jeton" value="<?= $escape($jetonPreferences) ?>">
			<p>
				<label for="langue"><?= \app\utils\Lang::e('prefs.langue') ?></label><br>
				<select id="langue" name="langue">
					<?php foreach (\app\utils\Lang::LANGUES as $code => $nom): ?>
						<option value="<?= $escape($code) ?>" <?= $preferences['langue'] === $code ? 'selected' : '' ?>><?= $escape($nom) ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label>
					<input type="checkbox" name="notifications" value="1" <?= $preferences['notifications'] ? 'checked' : '' ?>>
					<?= \app\utils\Lang::e('prefs.notifications') ?>
				</label><br>
				<small><?= \app\utils\Lang::e('prefs.notifications_aide') ?></small>
			</p>
			<button type="submit"><?= \app\utils\Lang::e('prefs.enregistrer') ?></button>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
