<?php /* Barre du compte connecté : $utilisateur vient de AuthMiddleware. */ ?>
<?php if (!empty($utilisateur)): ?>
	<header>
		<p>
			<a href="/customers">Clients</a> —
			Connecté : <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES, 'UTF-8') ?>
			(<?= htmlspecialchars($utilisateur['role'], ENT_QUOTES, 'UTF-8') ?>)
		</p>
		<form method="post" action="/logout">
			<input type="hidden" name="jeton" value="<?= \app\utils\Session::jetonCsrf() ?>">
			<button type="submit">Se déconnecter</button>
		</form>
	</header>
<?php endif; ?>
