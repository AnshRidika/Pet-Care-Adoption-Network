<?php
$pageTitle = $pageTitle ?? 'Pet Care & Adoption Network';
$roleCss = $roleCss ?? '';
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Pet Care &amp; Adoption Network</title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <?php if ($roleCss !== ''): ?>
        <link rel="stylesheet" href="<?= e(asset('css/' . $roleCss)) ?>">
    <?php endif; ?>
    <script>window.APP_BASE = <?= json_encode(BASE_URL, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
</head>
<body>
