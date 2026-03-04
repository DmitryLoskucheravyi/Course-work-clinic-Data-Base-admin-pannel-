<?php
// app/views/layout.php
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../auth/Auth.php';

$user = Auth::user();
$flash = get_flash();
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Clinic Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(base_url('/public/assets/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
  <?php require __DIR__ . '/partials/navbar.php'; ?>

  <main class="container py-4">
    <?php require __DIR__ . '/partials/flash.php'; ?>
    <?php require $viewFile; ?>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>