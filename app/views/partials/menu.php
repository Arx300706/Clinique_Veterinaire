<?php /* En-tête commun. $utilisateur vient de AuthMiddleware (absent pour un visiteur). */ ?>
<header>
	<a class="logo" href="/"><img src="/img/logo.svg" alt="" width="40" height="40"> <span>Clinique Vétérinaire</span></a>
	<nav aria-label="Menu principal">
		<a href="/">Accueil</a>
		<?php if (!empty($utilisateur)): ?>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'gestionnaire')): ?>
				<a href="/dashboard">Tableau de bord</a>
			<?php endif; ?>
			<a href="/customers">Clients</a>
			<a href="/customers/create">Nouveau client</a>
			<a href="/products">Produits et soins</a>
			<a href="/orders">Commandes</a>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'gestionnaire')): ?>
				<a href="/trash">Corbeille</a>
			<?php endif; ?>
			<?php if (\app\utils\Auth::aLeRole($utilisateur, 'administrateur')): ?>
				<a href="/admin/users">Comptes et rôles</a>
				<a href="/admin/journal">Journal d’audit</a>
			<?php endif; ?>
		<?php else: ?>
			<a href="/login">Connexion</a>
			<a href="/register">Inscription</a>
		<?php endif; ?>
		<?php if (!empty($utilisateur)): ?>
			<a href="/profile">Mon profil</a>
		<?php endif; ?>
	</nav>
	<?php if (!empty($utilisateur)): ?>
		<div class="compte">
		<p>
			Connecté : <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES, 'UTF-8') ?>
			(<?= htmlspecialchars($utilisateur['role'], ENT_QUOTES, 'UTF-8') ?>)
		</p>
		<form method="post" action="/logout">
			<input type="hidden" name="jeton" value="<?= \app\utils\Session::jetonCsrf() ?>">
			<button type="submit">Se déconnecter</button>
		</form>
		</div>
	<?php endif; ?>
</header>
<?php include __DIR__ . '/ariane.php'; ?>
<?php include __DIR__ . '/message.php'; ?>
