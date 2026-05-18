<form class="lead-form ajax-form glass-panel" action="<?= e(app_url('api/inquiry')) ?>" method="post">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="source" value="<?= e($activeSlug ?? 'website') ?>">
  <div class="row g-3">
    <div class="col-md-6"><input class="form-control glass-input" name="name" placeholder="Name" required></div>
    <div class="col-md-6"><input class="form-control glass-input" name="phone" placeholder="Phone" required></div>
    <div class="col-md-6"><input class="form-control glass-input" name="email" type="email" placeholder="Email"></div>
    <div class="col-md-6"><input class="form-control glass-input" name="visit_date" type="date"></div>
    <div class="col-12"><textarea class="form-control glass-input" name="message" rows="4" placeholder="Message"></textarea></div>
    <div class="col-12"><button class="btn-3d w-100" type="submit">Submit Inquiry</button><div class="form-result"></div></div>
  </div>
</form>
