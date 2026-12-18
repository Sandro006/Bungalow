<?php
declare(strict_types=1);

$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$ar = static fn (int|float|string $n): string => number_format((int) $n, 0, ',', ' ') . ' Ar';
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bungalows de Nosy Be — Simulateur de réservation</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar__inner">
      <div class="topbar__brand">
        <span class="topbar__logo" aria-hidden="true">S</span>
        <div>
          <strong class="topbar__title">Bungalows de Nosy Be</strong>
          <span class="topbar__subtitle">Simulateur de réservation &amp; tarification</span>
        </div>
      </div>
      <div class="topbar__meta" title="Date de simulation active">
        <span class="topbar__meta-label">Date simulée</span>
        <span class="topbar__meta-value"><?= $e($jour) ?></span>
      </div>
    </div>

    <nav class="topbar__nav" aria-label="Navigation principale">
      <div class="topbar__nav-inner">
        <?php $actif = $pageActive ?? 'accueil'; ?>
        <a href="/" class="nav-link <?= $actif === 'accueil' ? 'is-active' : '' ?>">Réservations</a>
        <a href="/devis" class="nav-link <?= $actif === 'devis' ? 'is-active' : '' ?>">Demande de séjour</a>
        <a href="/prochaine" class="nav-link <?= $actif === 'prochaine' ? 'is-active' : '' ?>">Prochaine arrivée</a>
      </div>
    </nav>
  </header>

  <main class="container">
