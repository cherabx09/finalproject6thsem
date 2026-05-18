<?php $title = $page['title'] ?? ($settings['site_name'] ?? 'THE STATUS RESIDENCY'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | THE STATUS RESIDENCY Greater Mohali</title>
  <meta name="description" content="<?= e($page['excerpt'] ?? 'Luxurious SOHO 1 BHK Flats in Greater Mohali with premium amenities and ocean-inspired living.') ?>">
  <meta name="theme-color" content="#00e5ff">
  <link rel="canonical" href="<?= e(app_url($activeSlug === 'home' ? '/' : $activeSlug)) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="Luxurious SOHO 1 BHK Flats in Greater Mohali.">
  <meta property="og:image" content="<?= e(asset('img/jai-maa-logo.png')) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="manifest" href="<?= e(app_url('manifest.json')) ?>">
  <link rel="icon" href="<?= e(asset('img/jai-maa-logo.png')) ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
  <script>window.APP_URL = "<?= e(rtrim(app_url('/'), '/')) ?>";</script>
  <script type="application/ld+json">{"@context":"https://schema.org","@type":"Residence","name":"THE STATUS RESIDENCY","address":"Greater Mohali","telephone":["70871-40005","82197-26044"],"amenityFeature":["Gym","Billiards","24 Hrs Security","Power Backup","Water Supply","Fully Furnished Flats"]}</script>
</head>
<body>
<div class="cursor-glow" aria-hidden="true"></div>
<div class="page-loader"><img src="<?= e(asset('img/jai-maa-logo.png')) ?>" alt="Jai Maa Company"><span>THE STATUS RESIDENCY</span></div>
<nav class="navbar navbar-expand-lg fixed-top luxury-nav">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(app_url('/')) ?>">
      <img src="<?= e(asset('img/jai-maa-logo.png')) ?>" alt="Jai Maa Company" class="brand-logo">
      <span><b>THE STATUS</b><small>RESIDENCY</small></span>
    </a>
    <button class="navbar-toggler btn-3d" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><i class="bi bi-list"></i></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <?php foreach ($menus as $menu): ?>
          <li class="nav-item"><a class="nav-link <?= trim($menu['url'],'/') === $activeSlug ? 'active' : '' ?>" href="<?= e(app_url($menu['url'])) ?>"><?= e($menu['label']) ?></a></li>
        <?php endforeach; ?>
        <li class="nav-item ms-lg-2"><button class="theme-toggle" type="button" aria-label="Toggle theme"><span></span><i class="bi bi-sun"></i><i class="bi bi-moon-stars"></i></button></li>
        <li class="nav-item ms-lg-2"><a class="btn-3d small-btn" href="<?= e(app_url('book-visit')) ?>">Book Visit</a></li>
      </ul>
    </div>
  </div>
</nav>
<main>
