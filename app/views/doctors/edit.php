<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<h1 class="h4 mb-3">Редагувати лікаря #<?= (int)$doctor['doctor_id'] ?></h1>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="<?= e(base_url('public/index.php?r=doctors/edit&id='.(int)$doctor['doctor_id'])) ?>">
      <div class="mb-3">
        <label class="form-label">Спеціальність *</label>
        <select class="form-select" name="speciality_id" required>
          <?php foreach ($specialities as $s): ?>
            <option value="<?= (int)$s['speciality_id'] ?>" <?= ((int)($old['speciality_id'] ?? 0) === (int)$s['speciality_id'])?'selected':'' ?>>
              <?= e($s['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">ПІБ *</label>
        <input class="form-control" name="full_name" required value="<?= e($old['full_name'] ?? '') ?>">
      </div>

      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Телефон</label>
          <input class="form-control" name="phone" value="<?= e($old['phone'] ?? '') ?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Email</label>
          <input class="form-control" name="email" value="<?= e($old['email'] ?? '') ?>">
        </div>
        <div class="col-md-2 mb-3">
          <label class="form-label">Кабінет</label>
          <input class="form-control" name="room" value="<?= e($old['room'] ?? '') ?>">
        </div>
        <div class="col-md-2 mb-3">
          <label class="form-label">Активний</label>
          <select class="form-select" name="is_active">
            <option value="1" <?= ((string)($old['is_active'] ?? '1')==='1')?'selected':'' ?>>так</option>
            <option value="0" <?= ((string)($old['is_active'] ?? '1')==='0')?'selected':'' ?>>ні</option>
          </select>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Оновити</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('public/index.php?r=doctors/index')) ?>">Назад</a>
      </div>
    </form>
  </div>
</div>