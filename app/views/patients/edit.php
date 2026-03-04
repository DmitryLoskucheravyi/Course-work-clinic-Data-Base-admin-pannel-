<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<h1 class="h4 mb-3">Редагувати пацієнта #<?= (int)$patient['patient_id'] ?></h1>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="<?= e(base_url('public/index.php?r=patients/edit&id='.(int)$patient['patient_id'])) ?>">
      <div class="mb-3">
        <label class="form-label">ПІБ *</label>
        <input class="form-control" name="full_name" required value="<?= e($old['full_name'] ?? '') ?>">
      </div>

      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Дата народження *</label>
          <input class="form-control" name="birth_date" required value="<?= e($old['birth_date'] ?? '') ?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Стать *</label>
          <select class="form-select" name="sex" required>
            <option value="F" <?= (($old['sex'] ?? '')==='F')?'selected':'' ?>>F</option>
            <option value="M" <?= (($old['sex'] ?? '')==='M')?'selected':'' ?>>M</option>
          </select>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Телефон *</label>
          <input class="form-control" name="phone" required value="<?= e($old['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Email</label>
          <input class="form-control" name="email" value="<?= e($old['email'] ?? '') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Адреса</label>
          <input class="form-control" name="address" value="<?= e($old['address'] ?? '') ?>">
        </div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Оновити</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('public/index.php?r=patients/index')) ?>">Назад</a>
      </div>
    </form>
  </div>
</div>