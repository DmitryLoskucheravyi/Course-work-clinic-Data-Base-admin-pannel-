<?php require_once __DIR__ . '/../../helpers/helpers.php'; ?>
<h1 class="h4 mb-3">Демонстрація запитів / VIEW / PROCEDURE</h1>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="post" class="d-flex flex-wrap gap-2">
      <button class="btn btn-outline-primary" name="action" value="q1">Виконати запит 1 (пошук пацієнта)</button>
      <button class="btn btn-outline-primary" name="action" value="q2">Виконати запит 2 (VIEW розклад)</button>
      <button class="btn btn-outline-success" name="action" value="q3">CALL sp_clinic_stats()</button>
      <button class="btn btn-outline-primary" name="action" value="q4">VIEW історія пацієнта</button>
    </form>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger mt-3 mb-0"><?= e($error) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($title)): ?>
  <h2 class="h6 mb-2"><?= e($title) ?></h2>
<?php endif; ?>

<?php if (is_array($result)): ?>
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-sm table-striped mb-0">
        <thead>
          <tr>
            <?php foreach ($columns as $c): ?>
              <th><?= e($c) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (count($result) === 0): ?>
            <tr><td colspan="<?= (int)count($columns) ?>" class="text-muted">Немає рядків</td></tr>
          <?php else: ?>
            <?php foreach ($result as $row): ?>
              <tr>
                <?php foreach ($columns as $c): ?>
                  <td><?= e((string)($row[$c] ?? '')) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>