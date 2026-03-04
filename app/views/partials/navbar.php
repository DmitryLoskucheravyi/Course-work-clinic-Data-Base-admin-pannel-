<?php
// app/views/partials/navbar.php
require_once __DIR__ . '/../../auth/Auth.php';
require_once __DIR__ . '/../../helpers/helpers.php';

$user = Auth::user();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= e(base_url('public/index.php')) ?>">Clinic Admin</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <?php if ($user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(base_url('public/index.php?r=patients/index')) ?>">Пацієнти</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(base_url('public/index.php?r=doctors/index')) ?>">Лікарі</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(base_url('public/index.php?r=appointments/index')) ?>">Записи</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(base_url('public/index.php?r=prescriptions/index')) ?>">Призначення</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(base_url('public/index.php?r=demo/index')) ?>">Демонстрація запитів</a></li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav">
        <?php if ($user): ?>
          <li class="nav-item">
            <span class="navbar-text me-3">
              <?= e($user['username']) ?> (<?= e($user['role']) ?>)
            </span>
          </li>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= e(base_url('public/logout.php')) ?>">Вийти</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= e(base_url('public/index.php?r=auth/login')) ?>">Увійти</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>