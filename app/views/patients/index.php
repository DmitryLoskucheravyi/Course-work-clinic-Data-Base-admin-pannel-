<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Пацієнти</h1>
  <div class="d-flex gap-2">
    <form class="d-flex gap-2" method="get" action="<?= e(base_url('public/index.php')) ?>">
      <input type="hidden" name="r" value="patients/index">
      <input class="form-control form-control-sm" name="q" placeholder="Пошук (ПІБ/телефон)" value="<?= e($q ?? '') ?>">
      <button class="btn btn-outline-secondary btn-sm">Пошук</button>
    </form>
    <a class="btn btn-primary btn-sm" href="<?= e(base_url('public/index.php?r=patients/create')) ?>">+ Додати</a>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>ID</th><th>ПІБ</th><th>Народж.</th><th>Стать</th><th>Телефон</th><th>Email</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($patients as $p): ?>
        <tr>
          <td><?= (int)$p['patient_id'] ?></td>
          <td><?= e($p['full_name']) ?></td>
          <td><?= e($p['birth_date']) ?></td>
          <td><?= e($p['sex']) ?></td>
          <td><?= e($p['phone']) ?></td>
          <td><?= e($p['email'] ?? '') ?></td>
          <td class="text-end">
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('public/index.php?r=patients/edit&id='.(int)$p['patient_id'])) ?>">Редагувати</a>
            <form class="d-inline" method="post" action="<?= e(base_url('public/index.php?r=patients/delete')) ?>" onsubmit="return confirm('Видалити пацієнта?');">
              <input type="hidden" name="id" value="<?= (int)$p['patient_id'] ?>">
              <button class="btn btn-outline-danger btn-sm">Видалити</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>