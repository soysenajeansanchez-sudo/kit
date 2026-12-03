<?php
/**
 * views/layout.php — El "marco" de todas las páginas.
 * Variables: $titulo (string), $contenido (HTML ya generado por la vista).
 *
 * Bootstrap 5.3.9 (estable) desde el CDN oficial jsDelivr con SRI:
 * el atributo integrity garantiza que el archivo no fue alterado.
 */
declare(strict_types=1);
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Aplicación') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
          crossorigin="anonymous">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">

<nav class="navbar bg-primary" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="/">Kit PHP + PostgreSQL</a>
    </div>
</nav>

<main class="container py-4">
    <?php foreach (tomarFlash() as $aviso): ?>
        <div class="alert alert-<?= e($aviso['tipo']) ?> alert-dismissible fade show" role="alert">
            <?= e($aviso['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endforeach; ?>

    <?= $contenido /* ya escapado dentro de cada vista */ ?>
</main>

<!-- JS al final: la página se pinta antes y se siente más rápida. -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous" defer></script>
</body>
</html>
