<?php
declare(strict_types=1);

$s = $saisie;

require __DIR__ . '/layouts/header.php';
require __DIR__ . '/partials/alert.php';
?>

<div class="page-split <?= !empty($resultat) ? 'page-split--with-result' : 'page-split--single' ?>">
  <div class="page-split__main">
    <?php require __DIR__ . '/partials/form-sejour.php'; ?>
  </div>
  <?php if (!empty($resultat)): ?>
    <div class="page-split__side">
      <?php require __DIR__ . '/partials/resultat.php'; ?>
    </div>
  <?php endif; ?>
</div>

<?php
require __DIR__ . '/layouts/footer.php';
