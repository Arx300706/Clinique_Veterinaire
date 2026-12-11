<?php /* Style et script communs. Le nonce est exigé par la Content-Security-Policy. */ ?>
<link rel="icon" href="/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/app.css">
<script src="/js/app.js" defer nonce="<?= htmlspecialchars((string) \Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>"></script>
