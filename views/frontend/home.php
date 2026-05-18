<?php require ROOT_PATH . '/views/partials/frontend-header.php'; ?>
<section class="hero-slider">
  <div class="ocean-waves"></div><canvas id="particles"></canvas>
  <div id="heroCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel">
    <div class="carousel-inner h-100">
      <?php foreach ($sliders as $i => $slide): ?>
        <div class="carousel-item h-100 <?= $i === 0 ? 'active' : '' ?>" style="background-image:linear-gradient(120deg,rgba(2,14,28,.78),rgba(0,229,255,.18)),url('<?= e($slide['image'] ? upload_url($slide['image']) : asset('img/jai-maa-logo.png')) ?>')">
          <div class="container hero-content">
            <span class="eyebrow" data-aos="fade-up">Greater Mohali</span>
            <h1 data-aos="fade-up" data-aos-delay="120"><?= e($slide['title']) ?></h1>
            <p data-aos="fade-up" data-aos-delay="220"><?= e($slide['subtitle']) ?></p>
            <div data-aos="fade-up" data-aos-delay="320"><a class="btn-3d" href="<?= e(app_url($slide['button_url'] ?: 'book-visit')) ?>"><?= e($slide['button_text'] ?: 'Book Private Visit') ?></a></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section overview">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6" data-aos="fade-right">
        <span class="eyebrow">Luxurious SOHO 1 BHK Flats</span>
        <h2>Ocean calm, city momentum, fully furnished luxury.</h2>
        <p>THE STATUS RESIDENCY brings high-efficiency SOHO living to Greater Mohali with premium finishes, business-ready comfort, and resort-minded amenities.</p>
        <div class="stats-grid">
          <div><b>24/7</b><span>Security</span></div><div><b>1 BHK</b><span>SOHO Flats</span></div><div><b>100%</b><span>Furnished</span></div>
        </div>
      </div>
      <div class="col-lg-6" data-aos="fade-left"><div class="glass-panel logo-showcase"><img src="<?= e(asset('img/jai-maa-logo.png')) ?>" alt="Jai Maa Company"></div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Amenities</span><h2>Premium Everyday Infrastructure</h2></div>
    <div class="row g-4"><?php foreach ($amenities as $item): ?><div class="col-md-6 col-lg-4" data-aos="zoom-in"><div class="glass-card"><i class="bi <?= e($item['icon']) ?>"></i><h3><?= e($item['title']) ?></h3><p><?= e($item['description']) ?></p></div></div><?php endforeach; ?></div>
  </div>
</section>

<section class="section band">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Featured Properties</span><h2>SOHO Residences Designed To Work Beautifully</h2></div>
    <div class="row g-4"><?php foreach ($properties as $property): ?><div class="col-lg-4 col-md-6" data-aos="fade-up"><article class="property-card"><img src="<?= e($property['image'] ? upload_url($property['image']) : asset('img/jai-maa-logo.png')) ?>" alt="<?= e($property['title']) ?>"><div><span><?= e($property['type']) ?></span><h3><?= e($property['title']) ?></h3><p><?= e($property['location']) ?> · <?= e($property['area']) ?></p><b><?= e($property['price_label']) ?></b><a class="btn-3d small-btn" href="<?= e(app_url('property/' . $property['slug'])) ?>">View Details</a></div></article></div><?php endforeach; ?></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Gallery</span><h2>Luxury In Every Frame</h2></div>
    <div class="gallery-grid"><?php foreach (array_slice($gallery,0,6) as $image): ?><a href="<?= e(upload_url($image['image'])) ?>" class="gallery-item" data-aos="fade-up"><img src="<?= e(upload_url($image['image'])) ?>" alt="<?= e($image['title']) ?>"><span><?= e($image['title']) ?></span></a><?php endforeach; ?></div>
  </div>
</section>

<section class="section band">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Flat Pricing</span><h2>Transparent Luxury Entry</h2></div>
    <div class="row g-4"><?php foreach ($floorPlans as $plan): ?><div class="col-lg-4" data-aos="flip-left"><div class="pricing-card"><h3><?= e($plan['title']) ?></h3><b><?= e($plan['price_label']) ?></b><p><?= e($plan['area']) ?></p><p><?= e($plan['description']) ?></p><a class="btn-3d" href="<?= e(app_url('book-visit')) ?>">Schedule Visit</a></div></div><?php endforeach; ?></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6" data-aos="fade-right"><div class="video-frame"><iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Project video" loading="lazy" allowfullscreen></iframe></div></div>
      <div class="col-lg-6" data-aos="fade-left"><div class="section-title text-start"><span class="eyebrow">Book Visit</span><h2>Reserve a private walkthrough</h2></div><?php require ROOT_PATH . '/views/partials/lead-form.php'; ?></div>
    </div>
  </div>
</section>

<section class="section band">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6"><div class="section-title text-start"><span class="eyebrow">Testimonials</span><h2>Trusted By Modern Buyers</h2></div><?php foreach (array_slice($testimonials,0,3) as $t): ?><div class="quote-card"><p>“<?= e($t['message']) ?>”</p><b><?= e($t['name']) ?></b><span><?= e($t['role']) ?></span></div><?php endforeach; ?></div>
      <div class="col-lg-6"><div class="section-title text-start"><span class="eyebrow">FAQs</span><h2>Quick Answers</h2></div><div class="accordion luxury-accordion" id="faqHome"><?php foreach (array_slice($faqs,0,5) as $i=>$faq): ?><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>"><?= e($faq['question']) ?></button></h3><div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqHome"><div class="accordion-body"><?= e($faq['answer']) ?></div></div></div><?php endforeach; ?></div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Insights</span><h2>Latest From The Residency Journal</h2></div>
    <div class="row g-4"><?php foreach ($blogs as $blog): ?><div class="col-lg-4"><article class="blog-card"><img src="<?= e($blog['image'] ? upload_url($blog['image']) : asset('img/jai-maa-logo.png')) ?>" alt="<?= e($blog['title']) ?>"><div><span><?= e($blog['category_name']) ?></span><h3><?= e($blog['title']) ?></h3><p><?= e($blog['excerpt']) ?></p><a class="btn-3d small-btn" href="<?= e(app_url('blog/' . $blog['slug'])) ?>">Read More</a></div></article></div><?php endforeach; ?></div>
  </div>
</section>

<section class="map-section"><iframe title="Greater Mohali map" loading="lazy" src="https://maps.google.com/maps?q=Greater%20Mohali&t=&z=12&ie=UTF8&iwloc=&output=embed"></iframe></section>
<?php require ROOT_PATH . '/views/partials/frontend-footer.php'; ?>
