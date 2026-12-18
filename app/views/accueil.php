<?php
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$ar = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$s = $saisie;
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bungalows de Nosy Be</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header><strong>Bungalows de Nosy Be</strong> <span>— simulateur de réservation</span></header>
<main>

<?php if ($message): ?>
  <section class="<?= $e($message['type']) ?>"><?= $e($message['texte']) ?></section>
<?php endif; ?>

<section>
  <h2>Demande de séjour</h2>
  <form method="post" action="/devis" class="grille">
    <label>Bungalow
      <select name="id_bungalow">
        <?php foreach ($bungalows as $b): ?>
          <option value="<?= $e($b['id']) ?>" <?= ((int) ($s['id_bungalow'] ?? 1) === (int) $b['id']) ? 'selected' : '' ?>>
            <?= $e($b['nom']) ?> — <?= $e($b['capacite']) ?> pl. — <?= $ar($b['prix_base']) ?>/nuit
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Nom du client <input name="nom_client" value="<?= $e($s['nom_client'] ?? '') ?>"></label>
    <label>Email <input name="email" value="<?= $e($s['email'] ?? '') ?>"></label>
    <label>Arrivée <input type="date" name="arrivee" value="<?= $e($s['arrivee'] ?? '') ?>"></label>
    <label>Départ <input type="date" name="depart" value="<?= $e($s['depart'] ?? '') ?>"></label>
    <label>Date du jour (simulation) <input type="date" name="jour" value="<?= $e($jour) ?>"></label>
    <label>Adultes <input type="number" name="adultes" min="0" value="<?= $e($s['adultes'] ?? 2) ?>"></label>
    <label>Enfants (moins de 12 ans) <input type="number" name="enfants" min="0" value="<?= $e($s['enfants'] ?? 0) ?>"></label>
    <label>&nbsp;<button type="submit">Calculer le devis</button></label>
  </form>
</section>

<section>
  <h2>Prochaine arrivée libre (bonus)</h2>
  <form method="post" action="/prochaine" class="grille">
    <label>Bungalow
      <select name="id_bungalow">
        <?php foreach ($bungalows as $b): ?>
          <option value="<?= $e($b['id']) ?>" <?= ((int) ($s['id_bungalow'] ?? 1) === (int) $b['id']) ? 'selected' : '' ?>>
            <?= $e($b['nom']) ?> — <?= $e($b['capacite']) ?> pl.
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Nombre de nuits <input type="number" name="nuits" min="1" value="3"></label>
    <label>Début de la recherche <input type="date" name="debut" value="<?= $e($jour) ?>"></label>
    <label>&nbsp;<button type="submit">Chercher</button></label>
  </form>
</section>

<?php if ($resultat): ?>
<section>
  <h2>Résultat</h2>
  <?php if (!empty($resultat['erreurs'])): ?>
    <ul class="erreur">
      <?php foreach ($resultat['erreurs'] as $texte): ?><li><?= $e($texte) ?></li><?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if (!empty($resultat['lignes'])): ?>
    <table>
      <?php foreach ($resultat['lignes'] as [$libelle, $valeur]): ?>
        <tr><td><?= $e($libelle) ?></td><td class="n"><?= is_int($valeur) ? $ar($valeur) : $e($valeur) ?></td></tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
  <?php if (!empty($resultat['detail'])): ?>
    <details><summary>Détail nuit par nuit</summary>
      <table>
        <?php foreach ($resultat['detail'] as [$nuit, $prix]): ?>
          <tr><td><?= $e($nuit) ?></td><td class="n"><?= $ar($prix) ?></td></tr>
        <?php endforeach; ?>
      </table>
    </details>
  <?php endif; ?>
  <?php if (!empty($resultat['reservable'])): ?>
    <form method="post" action="/reserver" style="margin-top:12px">
      <?php foreach (['id_bungalow', 'nom_client', 'email', 'arrivee', 'depart', 'adultes', 'enfants'] as $c): ?>
        <input type="hidden" name="<?= $c ?>" value="<?= $e($s[$c] ?? '') ?>">
      <?php endforeach; ?>
      <input type="hidden" name="jour" value="<?= $e($jour) ?>">
      <button class="vert" type="submit">Réserver et verser l'acompte</button>
    </form>
  <?php endif; ?>
</section>
<?php endif; ?>

<section>
  <h2>Réservations</h2>
  <table>
    <tr><th>N°</th><th>Bungalow</th><th>Client</th><th>Séjour</th><th class="n">Net</th><th class="n">Versé</th><th>Statut</th><th></th></tr>
    <?php foreach ($reservations as $r): ?>
      <tr class="<?= $r['statut'] === 'ANNULEE' ? 'annulee' : '' ?>">
        <td><?= $e($r['id']) ?></td><td><?= $e($r['bungalow']) ?></td><td><?= $e($r['nom_client']) ?></td>
        <td><?= $e($r['arrivee']) ?> → <?= $e($r['depart']) ?></td>
        <td class="n"><?= $ar($r['net']) ?></td><td class="n"><?= $ar($r['verse']) ?></td>
        <td><?= $e($r['statut']) ?><?= $r['statut'] === 'ANNULEE' ? ' (pénalité ' . $ar($r['penalite']) . ', remb. ' . $ar($r['remboursement']) . ')' : '' ?></td>
        <td><?php if ($r['statut'] === 'CONFIRMEE'): ?>
          <form method="post" action="/annuler/<?= $e($r['id']) ?>"><input type="hidden" name="jour" value="<?= $e($jour) ?>"><button>Annuler</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <p><small>Date du jour utilisée pour l'annulation : <?= $e($jour) ?> (modifiable dans le formulaire).</small></p>
</section>
</main>
</body>
</html>
