<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= $flash['message'] ?></div>
<?php endif; ?>