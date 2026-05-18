<?php require ROOT_PATH . '/views/partials/admin-header.php'; ?>
<div class="row g-4">
  <?php foreach ($stats as $label => $value): ?><div class="col-md-3"><div class="admin-card"><span class="eyebrow"><?= e(str_replace('_',' ', $label)) ?></span><h2 class="fw-bold"><?= e((string) $value) ?></h2></div></div><?php endforeach; ?>
</div>
<div class="row g-4 mt-1">
  <div class="col-lg-7"><div class="admin-card"><h2 class="h5 fw-bold">Lead Analytics</h2><canvas id="leadChart" height="130" data-new="<?= e((string)$stats['new_leads']) ?>" data-total="<?= e((string)$stats['leads']) ?>"></canvas></div></div>
  <div class="col-lg-5"><div class="admin-card"><h2 class="h5 fw-bold">Quick Actions</h2><div class="d-flex flex-wrap gap-2"><a class="btn-3d small-btn" href="<?= e(app_url('admin/edit/properties')) ?>">Add Property</a><a class="btn-3d small-btn" href="<?= e(app_url('admin/edit/blogs')) ?>">New Blog</a><a class="btn-3d small-btn" href="<?= e(app_url('admin/leads/export')) ?>">Export Leads</a></div></div></div>
</div>
<div class="admin-card mt-4"><div class="d-flex justify-content-between align-items-center"><h2 class="h5 fw-bold">Recent Inquiries</h2><a class="btn-3d small-btn" href="<?= e(app_url('admin/module/inquiries')) ?>">Manage All</a></div><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Status</th><th>Created</th></tr></thead><tbody><?php foreach (array_slice($recent,0,8) as $lead): ?><tr><td><?= e($lead['name']) ?></td><td><?= e($lead['phone']) ?></td><td><?= e($lead['email']) ?></td><td><?= e($lead['status']) ?></td><td><?= e($lead['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require ROOT_PATH . '/views/partials/admin-footer.php'; ?>
