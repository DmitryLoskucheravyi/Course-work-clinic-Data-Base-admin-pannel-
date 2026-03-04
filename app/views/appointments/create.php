<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<h1 class="h4 mb-3">Створити запис</h1>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="<?= e(base_url('public/index.php?r=appointments/create')) ?>">
      <div class="mb-3">
        <label class="form-label">Пацієнт *</label>
        <select class="form-select" name="patient_id" required>
          <option value="">--</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?= (int)$p['patient_id'] ?>" <?= ((int)($old['patient_id'] ?? 0) === (int)$p['patient_id'])?'selected':'' ?>>
              #<?= (int)$p['patient_id'] ?> — <?= e($p['full_name']) ?> (<?= e($p['phone']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">Лікар *</label>
        <select class="form-select" name="doctor_id" required>
          <option value="">--</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['doctor_id'] ?>" <?= ((int)($old['doctor_id'] ?? 0) === (int)$d['doctor_id'])?'selected':'' ?>>
              #<?= (int)$d['doctor_id'] ?> — <?= e($d['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Дата *</label>
          <input class="form-control" name="appt_date" placeholder="YYYY-MM-DD" required value="<?= e($old['appt_date'] ?? '') ?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Час *</label>
          <input class="form-control" name="appt_time" placeholder="HH:MM" required value="<?= e($old['appt_time'] ?? '') ?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Тривалість (хв) *</label>
          <input class="form-control" type="number" min="10" max="240" name="duration_minutes" value="<?= e((string)($old['duration_minutes'] ?? 30)) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Нотатка</label>
        <input class="form-control" name="note" value="<?= e($old['note'] ?? '') ?>">
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Створити</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('public/index.php?r=appointments/index')) ?>">Назад</a>
      </div>

      <div class="form-text mt-2">
        Якщо слот зайнятий — спрацює <b>trigger</b> і поверне повідомлення.
      </div>
    </form>
  </div>
</div>