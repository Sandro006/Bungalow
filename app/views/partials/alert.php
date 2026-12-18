<?php if (!empty($message)): ?>
  <section class="alert alert--<?= $e($message['type']) ?>" role="status">
    <span class="alert__badge"><?= $message['type'] === 'ok' ? '✓' : '!' ?></span>
    <p class="alert__text"><?= $e($message['texte']) ?></p>
  </section>
<?php endif; ?>
