<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | THE STATUS RESIDENCY</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
  <script>window.APP_URL = "<?= e(rtrim(app_url('/'), '/')) ?>";</script>
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="d-flex align-items-center gap-2 mb-4"><img src="<?= e(asset('img/jai-maa-logo.png')) ?>" class="brand-logo" alt="Logo"><b>STATUS CMS</b></div>
    <a href="<?= e(app_url('admin')) ?>" class="<?= empty($module) ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <?php foreach ($modules as $key => $_): ?>
      <a href="<?= e(app_url('admin/module/' . $key)) ?>" class="<?= ($module ?? '') === $key ? 'active' : '' ?>"><i class="bi bi-grid"></i> <?= e(ucwords(str_replace('_',' ', $key))) ?></a>
    <?php endforeach; ?>
    <hr><a href="<?= e(app_url('/')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> View Site</a><a href="<?= e(app_url('admin/logout')) ?>"><i class="bi bi-power"></i> Logout</a>
  </aside>
  <main class="admin-main">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div><span class="eyebrow">Admin Panel</span><h1 class="h3 fw-bold mb-0">THE STATUS RESIDENCY</h1></div>
      <button class="theme-toggle" type="button" aria-label="Toggle theme"><span></span><i class="bi bi-sun"></i><i class="bi bi-moon-stars"></i></button>
    </div>
