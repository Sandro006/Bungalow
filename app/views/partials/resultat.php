<?php if (!empty($resultat)): ?>
  <section class="card card--result">
    <div class="card__header">
      <h2 class="card__title">Résultat du devis</h2>
      <?php if (!empty($resultat['reservable'])): ?>
        <span class="pill pill--ok">Disponible</span>
      <?php else: ?>
        <span class="pill pill--danger">Non disponible</span>
      <?php endif; ?>
    </div>

    <?php if (!empty($resultat['erreurs'])): ?>
      <ul class="error-list">
        <?php foreach ($resultat['erreurs'] as $texte): ?>
          <li><?= $e($texte) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php if (!empty($resultat['lignes'])): ?>
      <div class="table-wrap">
        <table class="table table--summary">
          <tbody>
            <?php foreach ($resultat['lignes'] as [$libelle, $valeur]): ?>
              <tr>
                <td><?= $e($libelle) ?></td>
                <td class="num"><?= is_int($valeur) ? $ar($valeur) : $e($valeur) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php if (!empty($resultat['detail'])): ?>
      <details class="details-box">
        <summary>Détail nuit par nuit (<?= count($resultat['detail']) ?>)</summary>
        <div class="table-wrap">
          <table class="table table--compact">
            <tbody>
              <?php foreach ($resultat['detail'] as [$nuit, $prix]): ?>
                <tr>
                  <td><?= $e($nuit) ?></td>
                  <td class="num"><?= $ar($prix) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </details>
    <?php endif; ?>

    <?php if (!empty($resultat['reservable'])): ?>
      <form method="post" action="/reserver" class="reserve-action">
        <?php foreach (['id_bungalow', 'nom_client', 'email', 'arrivee', 'depart', 'adultes', 'enfants'] as $c): ?>
          <input type="hidden" name="<?= $c ?>" value="<?= $e($s[$c] ?? '') ?>">
        <?php endforeach; ?>
        <input type="hidden" name="jour" value="<?= $e($jour) ?>">
        <button class="btn btn--success" type="submit">Réserver et verser l'acompte</button>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>
