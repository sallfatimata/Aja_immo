<?php
/**
 * layouts/main.php
 * Squelette commun à toutes les pages : <head>, en-tête, pied de page, scripts.
 *
 * Une page l'utilise ainsi :
 *   <?= $this->extend('layouts/main') ?>
 *   <?= $this->section('content') ?> ... <?= $this->endSection() ?>
 *
 * Sections optionnelles : styles (CSS de la page), modals, scripts (JS de la page).
 */
helper('ajamat');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'AJAMAT IMMOBILIER') ?></title>

    <!-- Tout est local : aucune requête vers un CDN -->
    <link rel="stylesheet" href="<?= asset_url('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>

<body>

    <?= $this->include('partials/header') ?>

    <main>
        <?= $this->include('partials/flash') ?>
        <?= $this->renderSection('content') ?>
    </main>

    <?= $this->include('partials/footer') ?>

    <!-- Les modals doivent rester hors de <main> (les sections animées cassent position:fixed) -->
    <?= $this->renderSection('modals') ?>

    <script src="<?= asset_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset_url('js/app.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>
