<section class="card">
  <div class="card__header">
    <div>
      <h2 class="card__title">Demande de séjour</h2>
      <p class="card__desc">Calculez un devis détaillé avant de confirmer la réservation.</p>
    </div>
  </div>

  <form method="post" action="/devis" class="form-grid">
    <label class="field field--full">
      <span class="field__label">Bungalow</span>
      <select name="id_bungalow">
        <?php foreach ($bungalows as $b): ?>
          <option value="<?= $e($b['id']) ?>" <?= ((int) ($s['id_bungalow'] ?? 1) === (int) $b['id']) ? 'selected' : '' ?>>
            <?= $e($b['nom']) ?> — <?= $e($b['capacite']) ?> pl. — <?= $ar($b['prix_base']) ?>/nuit
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="field">
      <span class="field__label">Nom du client</span>
      <input name="nom_client" placeholder="Ex. Rakoto Jean" value="<?= $e($s['nom_client'] ?? '') ?>">
    </label>

    <label class="field">
      <span class="field__label">Email</span>
      <input name="email" type="email" placeholder="client@exemple.mg" value="<?= $e($s['email'] ?? '') ?>">
    </label>

    <label class="field">
      <span class="field__label">Date du jour (simulation)</span>
      <input type="date" name="jour" value="<?= $e($jour) ?>">
    </label>

    <label class="field">
      <span class="field__label">Arrivée</span>
      <input type="date" name="arrivee" value="<?= $e($s['arrivee'] ?? '') ?>">
    </label>

    <label class="field">
      <span class="field__label">Départ</span>
      <input type="date" name="depart" value="<?= $e($s['depart'] ?? '') ?>">
    </label>

    <div class="field-pair">
      <label class="field">
        <span class="field__label">Adultes</span>
        <input type="number" name="adultes" min="0" value="<?= $e($s['adultes'] ?? 2) ?>">
      </label>

      <label class="field">
        <span class="field__label">Enfants (&lt; 12 ans)</span>
        <input type="number" name="enfants" min="0" value="<?= $e($s['enfants'] ?? 0) ?>">
      </label>
    </div>

    <div class="form-actions field--full">
      <button type="submit" class="btn btn--primary">Calculer le devis</button>
    </div>
  </form>
</section>
