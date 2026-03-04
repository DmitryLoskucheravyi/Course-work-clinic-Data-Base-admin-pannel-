<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Записи</h1>
  <?php if (in_array($user['role'], ['admin','registrar'], true)): ?>
    <a class="btn btn-primary btn-sm" href="<?= e(base_url('public/index.php?r=appointments/create')) ?>">+ Додати</a>
  <?php endif; ?>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get" action="<?= e(base_url('public/index.php')) ?>">
      <input type="hidden" name="r" value="appointments/index">
      <div class="col-md-4">
        <label class="form-label">Дата</label>
        <input class="form-control" name="date" placeholder="YYYY-MM-DD" value="<?= e($date ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Лікар</label>
        <select class="form-select" name="doctor_id" <?= ($user['role']==='doctor')?'disabled':'' ?>>
          <option value="0">-- всі --</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['doctor_id'] ?>" <?= ((int)$doctorId === (int)$d['doctor_id'])?'selected':'' ?>>
              <?= e($d['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if ($user['role']==='doctor'): ?>
          <div class="form-text">Для ролі doctor фільтр за лікарем фіксований.</div>
        <?php endif; ?>
      </div>
      <div class="col-md-4 d-flex align-items-end gap-2">
        <button class="btn btn-outline-secondary">Фільтр</button>
        <a class="btn btn-outline-dark" href="<?= e(base_url('public/index.php?r=appointments/index')) ?>">Скинути</a>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>ID</th><th>Дата</th><th>Час</th><th>Пацієнт</th><th>Лікар</th><th>Статус</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($appointments as $a): ?>
        <tr>
          <td><?= (int)$a['appointment_id'] ?></td>
          <td><?= e($a['appt_date']) ?></td>
          <td><?= e(substr((string)$a['appt_time'], 0, 5)) ?></td>
          <td><?= e($a['patient_name']) ?></td>
          <td><?= e($a['doctor_name']) ?></td>
          <td><?= e($a['status']) ?></td>
          <td class="text-end">
            <?php if (in_array($user['role'], ['admin','registrar'], true)): ?>
              <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('public/index.php?r=appointments/edit&id='.(int)$a['appointment_id'])) ?>">Редагувати</a>
            <?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?>
              <form class="d-inline" method="post" action="<?= e(base_url('public/index.php?r=appointments/delete')) ?>" onsubmit="return confirm('Видалити запис?');">
                <input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
                <button class="btn btn-outline-danger btn-sm">Видалити</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>