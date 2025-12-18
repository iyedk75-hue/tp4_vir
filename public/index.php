<?php
declare(strict_types=1);

$title = 'tp4_vir';
$message = "Le site est en ligne sur Render.";
$repoUrl = 'https://github.com/iyedk75-hue/tp4_vir';

$phpVersion = PHP_VERSION;
$serverTime = (new DateTimeImmutable())->format('Y-m-d H:i:s');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="card">
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="meta">
            PHP <?= htmlspecialchars($phpVersion, ENT_QUOTES, 'UTF-8') ?> |
            <?= htmlspecialchars($serverTime, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <a class="link" href="<?= htmlspecialchars($repoUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
            Voir le projet sur GitHub
        </a>
    </main>
</body>
</html>
