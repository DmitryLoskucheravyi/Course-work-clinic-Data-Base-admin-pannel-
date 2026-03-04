<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h4 mb-0">Лікарі</h1>
  <a class="btn btn-primary btn-sm" href="<?= e(base_url('public/index.php?r=doctors/create')) ?>">+ Додати</a>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>ID</th><th>ПІБ</th><th>Спеціальність</th><th>Кабінет</th><th>Email</th><th>Активний</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($doctors as $d): ?>
        <tr>
          <td><?= (int)$d['doctor_id'] ?></td>
          <td><?= e($d['full_name']) ?></td>
          <td><?= e($d['speciality']) ?></td>
          <td><?= e($d['room'] ?? '') ?></td>
          <td><?= e($d['email'] ?? '') ?></td>
          <td><?= (int)$d['is_active'] === 1 ? 'так' : 'ні' ?></td>
          <td class="text-end">
            <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('public/index.php?r=doctors/edit&id='.(int)$d['doctor_id'])) ?>">Редагувати</a>
            <form class="d-inline" method="post" action="<?= e(base_url('public/index.php?r=doctors/delete')) ?>" onsubmit="return confirm('Видалити лікаря?');">
              <input type="hidden" name="id" value="<?= (int)$d['doctor_id'] ?>">
              <button class="btn btn-outline-danger btn-sm">Видалити</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>