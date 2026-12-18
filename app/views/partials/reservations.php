<section class="card">
  <div class="card__header">
    <div>
      <h2 class="card__title">Réservations</h2>
      <p class="card__desc">
        Date du jour utilisée pour l'annulation : <strong><?= $e($jour) ?></strong> (modifiable depuis <a href="/devis" class="inline-link">Demande de séjour</a>).
      </p>
    </div>
    <div class="card__actions">
      <span class="pill"><?= count($reservations) ?> dossier(s)</span>
      <a href="/devis" class="btn btn--primary btn--sm">Nouvelle demande</a>
    </div>
  </div>

  <?php if (empty($reservations)): ?>
    <p class="empty-state">Aucune réservation enregistrée pour le moment.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>N°</th>
            <th>Bungalow</th>
            <th>Client</th>
            <th>Séjour</th>
            <th class="num">Net</th>
            <th class="num">Versé</th>
            <th>Statut</th>
            <th class="num">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reservations as $r): ?>
            <?php $estAnnulee = $r['statut'] === 'ANNULEE'; ?>
            <tr class="<?= $estAnnulee ? 'row--cancelled' : '' ?>">
              <td class="num">#<?= $e($r['id']) ?></td>
              <td><strong><?= $e($r['bungalow']) ?></strong></td>
              <td><?= $e($r['nom_client']) ?></td>
              <td class="dates"><?= $e($r['arrivee']) ?> → <?= $e($r['depart']) ?></td>
              <td class="num"><?= $ar($r['net']) ?></td>
              <td class="num"><?= $ar($r['verse']) ?></td>
              <td>
                <span class="pill <?= $estAnnulee ? 'pill--muted' : 'pill--ok' ?>">
                  <?= $e($r['statut']) ?>
                </span>
                <?php if ($estAnnulee): ?>
                  <span class="cancel-meta">
                    pénalité <?= $ar($r['penalite']) ?>, remb. <?= $ar($r['remboursement']) ?>
                  </span>
                <?php endif; ?>
              </td>
              <td class="num">
                <?php if ($r['statut'] === 'CONFIRMEE'): ?>
                  <form method="post" action="/annuler/<?= $e($r['id']) ?>">
                    <input type="hidden" name="jour" value="<?= $e($jour) ?>">
                    <button type="submit" class="btn btn--danger-outline btn--sm">Annuler</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
