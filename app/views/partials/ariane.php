<?php /* Fil d'Ariane. La vue définit $ariane : [libellé => adresse], l'adresse vaut null pour la page en cours. */ ?>
<?php if (!empty($ariane)): ?>
	<nav class="ariane" aria-label="<?= \app\utils\Lang::e('ariane.label') ?>">
		<ol>
			<li><a href="/"><?= \app\utils\Lang::e('menu.accueil') ?></a></li>
			<?php foreach ($ariane as $libelle => $adresse): ?>
				<?php if ($adresse === null): ?>
					<li aria-current="page"><?= htmlspecialchars((string) $libelle, ENT_QUOTES, 'UTF-8') ?></li>
				<?php else: ?>
					<li><a href="<?= htmlspecialchars($adresse, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $libelle, ENT_QUOTES, 'UTF-8') ?></a></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ol>
	</nav>
<?php endif; ?>
