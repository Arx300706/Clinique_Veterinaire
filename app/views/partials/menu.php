<?php /* En-tête commun. $utilisateur vient de AuthMiddleware (absent pour un visiteur). */ ?>
<header>
	<a class="logo" href="/"><img src="/img/logo.svg" alt="" width="40" height="40"> <span>Clinique Vétérinaire</span></a>
	<nav aria-label="<?= \app\utils\Lang::e('menu.aria') ?>">
		<a href="/"><?= \app\utils\Lang::e('menu.accueil') ?></a>
		<?php if (!empty($utilisateur)): ?>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'gestionnaire')): ?>
				<a href="/dashboard"><?= \app\utils\Lang::e('menu.tableau') ?></a>
			<?php endif; ?>
			<a href="/customers"><?= \app\utils\Lang::e('menu.clients') ?></a>
			<a href="/customers/create"><?= \app\utils\Lang::e('menu.nouveau_client') ?></a>
			<a href="/products"><?= \app\utils\Lang::e('menu.produits') ?></a>
			<a href="/orders"><?= \app\utils\Lang::e('menu.commandes') ?></a>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'gestionnaire')): ?>
				<a href="/trash"><?= \app\utils\Lang::e('menu.corbeille') ?></a>
			<?php endif; ?>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'administrateur')): ?>
				<a href="/admin/users"><?= \app\utils\Lang::e('menu.comptes') ?></a>
				<a href="/admin/journal"><?= \app\utils\Lang::e('menu.journal') ?></a>
			<?php endif; ?>
		<?php else: ?>
			<a href="/login"><?= \app\utils\Lang::e('menu.connexion') ?></a>
			<a href="/register"><?= \app\utils\Lang::e('menu.inscription') ?></a>
		<?php endif; ?>
		<?php if (!empty($utilisateur)): ?>
			<a href="/profile"><?= \app\utils\Lang::e('menu.profil') ?></a>
		<?php endif; ?>
	</nav>
	<?php if (!empty($utilisateur)): ?>
		<div class="compte">
		<p>
			<?= \app\utils\Lang::e('menu.connecte') ?> <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES, 'UTF-8') ?>
			(<?= \app\utils\Lang::e('role.' . $utilisateur['role']) ?>)
		</p>
		<form method="post" action="/logout">
			<input type="hidden" name="jeton" value="<?= \app\utils\Session::jetonCsrf() ?>">
			<button type="submit"><?= \app\utils\Lang::e('menu.deconnexion') ?></button>
		</form>
		</div>
	<?php endif; ?>
</header>
<?php include __DIR__ . '/ariane.php'; ?>
<?php include __DIR__ . '/message.php'; ?>
