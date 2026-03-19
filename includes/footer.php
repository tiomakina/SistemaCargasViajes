<?php
function mostrarFooter() {
    $env = IS_TEST ? '<span class="badge bg-warning text-dark ms-2">TEST</span>' : '';
    ?>
    <footer class="footer mt-auto py-3 bg-light border-top">
        <div class="container-fluid text-center text-muted small">
            <i class="bi bi-truck-front-fill text-primary"></i>
            <strong>TRANSPORTES LASAMA LTDA.</strong> — Sistema de Programación de Cargas
            v<?= APP_VERSION ?><?= $env ?>
            &nbsp;|&nbsp; <?= date('Y') ?>
        </div>
    </footer>
    <?php
}

function pageHead(string $title = '', bool $printMode = false) {
    $t = $title ? e($title) . ' — ' : '';
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t ?><?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>assets/css/style.css" rel="stylesheet">
    <link href="<?= APP_URL ?>assets/css/stitch.css" rel="stylesheet">
    <?php if ($printMode): ?>
    <link href="<?= APP_URL ?>assets/css/print.css" rel="stylesheet" media="print">
    <?php endif; ?>
    </head>
    <body class="d-flex flex-column min-vh-100">
    <?php
}
