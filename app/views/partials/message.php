<?php
/*
 * Message affiché après une action (succès ou erreur), sur n'importe quelle page.
 * Le texte dit le type : la couleur ne fait qu'aider.
 */
$flash = is_array($message ?? null) ? $message : \app\utils\Session::lireMessage();
?>
<?php if ($flash !== null): ?>
	<p class="flash" role="<?= $flash['type'] === 'erreur' ? 'alert' : 'status' ?>">
		<strong><?= \app\utils\Lang::e($flash['type'] === 'erreur' ? 'flash.erreur' : 'flash.succes') ?> :</strong> <?= htmlspecialchars($flash['texte'], ENT_QUOTES, 'UTF-8') ?>
	</p>
<?php endif; ?>
