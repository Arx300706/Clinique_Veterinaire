<?php /* Style et script communs. Le nonce est exigé par la Content-Security-Policy. */ ?>
<link rel="icon" href="/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/app.css">
<?php /* Les textes du script (messages de connexion) viennent des fichiers de langue : voir app/lang/. */ ?>
<script src="/js/app.js" defer nonce="<?= htmlspecialchars((string) \Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>"
	data-envoi="<?= \app\utils\Lang::e('reseau.envoi') ?>"
	data-hors-ligne-bandeau="<?= \app\utils\Lang::e('reseau.hors_ligne_bandeau') ?>"
	data-retabli="<?= \app\utils\Lang::e('reseau.retabli') ?>"
	data-hors-ligne="<?= \app\utils\Lang::e('reseau.hors_ligne') ?>"
	data-echec="<?= \app\utils\Lang::e('reseau.echec') ?>"
	data-delai="<?= \app\utils\Lang::e('reseau.delai') ?>"
	data-reessayer="<?= \app\utils\Lang::e('reseau.reessayer') ?>"></script>
