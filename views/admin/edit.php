<?php require ROOT_PATH . '/views/partials/admin-header.php'; ?>
<form class="admin-card" method="post" enctype="multipart/form-data">
  <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h4 fw-bold mb-0"><?= e(($row ? 'Edit ' : 'Create ') . ucwords(str_replace('_',' ', $module))) ?></h2><a class="btn-3d small-btn alt" href="<?= e(app_url('admin/module/' . $module)) ?>">Back</a></div>
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <div class="row g-3">
    <?php foreach ($fields as $name => $config): $type=$config['type']; $value=(string)($row[$name] ?? ''); ?>
      <div class="<?= in_array($type, ['textarea','richtext','file'], true) ? 'col-12' : 'col-md-6' ?>">
        <label class="form-label fw-bold"><?= e(ucwords(str_replace('_',' ', $name))) ?></label>
        <?php if ($type === 'textarea'): ?><textarea class="form-control glass-input" name="<?= e($name) ?>" rows="4"><?= e($value) ?></textarea>
        <?php elseif ($type === 'richtext'): ?><input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>"><div class="rich-editor"><?= $value ?></div>
        <?php elseif ($type === 'file'): ?><input class="form-control glass-input" name="<?= e($name) ?>" type="file"><?php if ($value): ?><small>Current: <?= e($value) ?></small><?php endif; ?>
        <?php else: ?><input class="form-control glass-input" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>"><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <button class="btn-3d mt-4" type="submit">Save Changes</button>
</form>
<?php require ROOT_PATH . '/views/partials/admin-footer.php'; ?>
