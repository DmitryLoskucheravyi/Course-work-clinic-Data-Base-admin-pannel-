<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Призначення</h1>
  <?php if (in_array($user['role'], ['admin','doctor'], true)): ?>
    <a class="btn btn-primary btn-sm" href="<?= e(base_url('public/index.php?r=prescriptions/create')) ?>">+ Додати</a>
  <?php endif; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>ID</th><th>Дата</th><th>Пацієнт</th><th>Лікар</th><th>Ліки</th><th>Доза</th><th>Інструкція</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($prescriptions as $pr): ?>
        <tr>
          <td><?= (int)$pr['prescription_id'] ?></td>
          <td><?= e($pr['appt_date']) ?> <?= e(substr((string)$pr['appt_time'],0,5)) ?></td>
          <td><?= e($pr['patient_name']) ?></td>
          <td><?= e($pr['doctor_name']) ?></td>
          <td><?= e($pr['medication']) ?></td>
          <td><?= e($pr['dosage']) ?></td>
          <td><?= e($pr['instructions'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>