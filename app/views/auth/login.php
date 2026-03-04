<?php
require_once __DIR__ . '/../../helpers/helpers.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Вхід</h1>
        <form method="post" action="<?= e(base_url('public/index.php?r=auth/login')) ?>">
          <div class="mb-3">
            <label class="form-label">Логін</label>
            <input class="form-control" name="username" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Пароль</label>
            <input class="form-control" type="password" name="password" required>
          </div>
          <button class="btn btn-primary w-100">Увійти</button>

          <hr>
          <div class="small text-muted">
            Тестові логіни (після seed паролів у БД):<br>
            admin / Admin123!<br>
            registrar / Registrar123!<br>
            doctor / Doctor123!
          </div>
        </form>
      </div>
    </div>
  </div>
</div>