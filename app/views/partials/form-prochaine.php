<section class="card card--accent">
  <div class="card__header">
    <div>
      <span class="pill pill--info">Bonus</span>
      <h2 class="card__title">Prochaine arrivée libre</h2>
      <p class="card__desc">Trouvez le premier créneau disponible pour un séjour consécutif.</p>
    </div>
  </div>

  <form method="post" action="/prochaine" class="form-stack">
    <label class="field">
      <span class="field__label">Bungalow</span>
      <select name="id_bungalow">
        <?php foreach ($bungalows as $b): ?>
          <option value="<?= $e($b['id']) ?>" <?= ((int) ($idBungalow ?? 1) === (int) $b['id']) ? 'selected' : '' ?>>
            <?= $e($b['nom']) ?> — <?= $e($b['capacite']) ?> pl.
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="field-pair">
      <label class="field">
        <span class="field__label">Nombre de nuits</span>
        <input type="number" name="nuits" min="1" value="<?= $e($nuits ?? 3) ?>">
      </label>

      <label class="field">
        <span class="field__label">Début de recherche</span>
        <input type="date" name="debut" value="<?= $e($debut ?? $jour) ?>">
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn--secondary">Chercher un créneau</button>
    </div>
  </form>
</section>
