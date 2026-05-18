<?php require ROOT_PATH . '/views/partials/frontend-header.php'; ?>
<section class="inner-hero">
  <div class="container">
    <span class="eyebrow">THE STATUS RESIDENCY</span>
    <h1><?= e($page['title']) ?></h1>
    <p><?= e($page['excerpt'] ?? 'Luxurious SOHO 1 BHK Flats in Greater Mohali') ?></p>
  </div>
</section>

<?php if ($activeSlug === 'properties'): ?>
<section class="section"><div class="container"><div class="row g-4"><?php foreach ($properties as $property): ?><div class="col-lg-4 col-md-6"><article class="property-card"><img src="<?= e($property['image'] ? upload_url($property['image']) : asset('img/jai-maa-logo.png')) ?>" alt="<?= e($property['title']) ?>"><div><span><?= e($property['status']) ?></span><h3><?= e($property['title']) ?></h3><p><?= e($property['location']) ?> · <?= e($property['area']) ?></p><b><?= e($property['price_label']) ?></b><a class="btn-3d small-btn" href="<?= e(app_url('property/' . $property['slug'])) ?>">View Details</a></div></article></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'amenities'): ?>
<section class="section"><div class="container"><div class="row g-4"><?php foreach ($amenities as $item): ?><div class="col-md-6 col-lg-4"><div class="glass-card"><i class="bi <?= e($item['icon']) ?>"></i><h3><?= e($item['title']) ?></h3><p><?= e($item['description']) ?></p></div></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'gallery'): ?>
<section class="section"><div class="container"><div class="gallery-grid"><?php foreach ($gallery as $image): ?><a href="<?= e(upload_url($image['image'])) ?>" class="gallery-item"><img src="<?= e(upload_url($image['image'])) ?>" alt="<?= e($image['title']) ?>"><span><?= e($image['title']) ?></span></a><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'floor-plans' || $activeSlug === 'flat-pricing'): ?>
<section class="section"><div class="container"><div class="row g-4"><?php foreach ($floorPlans as $plan): ?><div class="col-lg-4"><div class="pricing-card"><img src="<?= e($plan['image'] ? upload_url($plan['image']) : asset('img/jai-maa-logo.png')) ?>" alt="<?= e($plan['title']) ?>"><h3><?= e($plan['title']) ?></h3><b><?= e($plan['price_label']) ?></b><p><?= e($plan['area']) ?></p><p><?= e($plan['description']) ?></p><a class="btn-3d" href="<?= e(app_url('book-visit')) ?>">Book Visit</a></div></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'testimonials'): ?>
<section class="section"><div class="container"><div class="row g-4"><?php foreach ($testimonials as $t): ?><div class="col-lg-4"><div class="quote-card"><p>“<?= e($t['message']) ?>”</p><b><?= e($t['name']) ?></b><span><?= e($t['role']) ?></span></div></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'faqs'): ?>
<section class="section"><div class="container"><div class="accordion luxury-accordion" id="faqPage"><?php foreach ($faqs as $i=>$faq): ?><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#faqp<?= $i ?>"><?= e($faq['question']) ?></button></h3><div id="faqp<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqPage"><div class="accordion-body"><?= e($faq['answer']) ?></div></div></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'blogs'): ?>
<section class="section"><div class="container"><div class="row g-4"><?php foreach ($blogs as $blog): ?><div class="col-lg-4"><article class="blog-card"><img src="<?= e($blog['image'] ? upload_url($blog['image']) : asset('img/jai-maa-logo.png')) ?>" alt="<?= e($blog['title']) ?>"><div><span><?= e($blog['category_name']) ?></span><h3><?= e($blog['title']) ?></h3><p><?= e($blog['excerpt']) ?></p><a class="btn-3d small-btn" href="<?= e(app_url('blog/' . $blog['slug'])) ?>">Read More</a></div></article></div><?php endforeach; ?></div></div></section>
<?php elseif ($activeSlug === 'contact' || $activeSlug === 'book-visit'): ?>
<section class="section"><div class="container"><div class="row g-5"><div class="col-lg-6"><h2>Talk to our luxury advisor</h2><p>Call <a href="tel:7087140005">70871-40005</a> or <a href="tel:8219726044">82197-26044</a>.</p><div class="map-section compact"><iframe title="Greater Mohali map" loading="lazy" src="https://maps.google.com/maps?q=Greater%20Mohali&t=&z=12&ie=UTF8&iwloc=&output=embed"></iframe></div></div><div class="col-lg-6"><?php require ROOT_PATH . '/views/partials/lead-form.php'; ?></div></div></div></section>
<?php else: ?>
<section class="section"><div class="container cms-content glass-panel"><?= $page['content'] ?></div></section>
<?php endif; ?>

<?php foreach ($sections as $section): ?>
  <section class="section <?= $section['section_key'] === 'band' ? 'band' : '' ?>"><div class="container"><div class="row align-items-center g-4"><div class="col-lg-<?= $section['image'] ? '7' : '12' ?>"><span class="eyebrow"><?= e($section['section_key']) ?></span><h2><?= e($section['title']) ?></h2><p><?= e($section['subtitle']) ?></p><div class="cms-content"><?= $section['body'] ?></div><?php if ($section['cta_label']): ?><a class="btn-3d" href="<?= e(app_url($section['cta_url'])) ?>"><?= e($section['cta_label']) ?></a><?php endif; ?></div><?php if ($section['image']): ?><div class="col-lg-5"><img class="section-image" src="<?= e(upload_url($section['image'])) ?>" alt="<?= e($section['title']) ?>"></div><?php endif; ?></div></div></section>
<?php endforeach; ?>
<?php require ROOT_PATH . '/views/partials/frontend-footer.php'; ?>
