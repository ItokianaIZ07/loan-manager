<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'UEMS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-body">
    <main class="auth-wrap">
        <a class="brand auth-brand" href="/"><span class="brand-mark">U</span><span><strong>UEMS</strong><small>GESTION UNIVERSITAIRE</small></span></a>
        <?= $content ?? '' ?>
        <p class="auth-legal">© <?= date('Y') ?> UEMS · Système de gestion des prêts universitaires</p>
    </main>
</body>
</html>
