<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<h1 class="h4 mb-3">Додати призначення</h1>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" action="<?= e(base_url('public/index.php?r=prescriptions/create')) ?>">
      <div class="mb-3">
        <label class="form-label">Прийом *</label>
        <select class="form-select" name="appointment_id" required>
          <option value="">--</option>
          <?php foreach ($appointments as $a): ?>
            <?php
              $label = isset($a['doctor_name'])
                ? (e($a['appt_date']).' '.e(substr((string)$a['appt_time'],0,5)).' — '.e($a['patient_name']).' / '.e($a['doctor_name']))
                : (e($a['appt_date']).' '.e(substr((string)$a['appt_time'],0,5)).' — '.e($a['patient_name']));
            ?>
            <option value="<?= (int)$a['appointment_id'] ?>">#<?= (int)$a['appointment_id'] ?> — <?= $label ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($user['role'] === 'doctor'): ?>
          <div class="form-text">Для doctor показані тільки ваші прийоми.</div>
        <?php endif; ?>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Ліки *</label>
          <input class="form-control" name="medication" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Дозування *</label>
          <input class="form-control" name="dosage" required>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Інструкція</label>
        <input class="form-control" name="instructions">
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Зберегти</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('public/index.php?r=prescriptions/index')) ?>">Назад</a>
      </div>
    </form>
  </div>
</div>