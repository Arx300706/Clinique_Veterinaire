<?php
use app\models\OrderModel;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$prix = static fn ($v): string => number_format((float) $v, 0, ',', ' ') . ' Ar';
$ariane = ['Commandes' => \app\utils\Liste::derniere('/orders'), 'Commande n° ' . (int) $order['id_order'] => '/orders/' . (int) $order['id_order'], 'Annuler' => null];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Annuler une commande — Clinique Vétérinaire</title>
	<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
	<?php include __DIR__ . '/../partials/menu.php'; ?>
	<main>
		<h1>Annuler la commande n° <?= (int) $order['id_order'] ?> ?</h1>
		<p>Client : <?= $escape($order['client_prenom'] . ' ' . $order['client_nom']) ?>, total <?= $prix($order['total']) ?>.</p>
		<p>La commande reste dans l’historique avec le statut « Annulée ». Elle ne pourra plus être modifiée.</p>
		<form method="post" action="/orders/<?= (int) $order['id_order'] ?>/cancel">
			<input type="hidden" name="jeton" value="<?= $escape($jeton) ?>">
			<button type="submit" class="danger">Oui, annuler la commande</button>
			<a href="/orders/<?= (int) $order['id_order'] ?>">Retour</a>
		</form>
	</main>
	<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
