</main>
<footer class="luxury-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <img src="<?= e(asset('img/jai-maa-logo.png')) ?>" class="footer-logo" alt="Jai Maa Company">
        <h3>THE STATUS RESIDENCY</h3>
        <p>Luxurious SOHO 1 BHK Flats crafted for modern business living in Greater Mohali.</p>
      </div>
      <div class="col-lg-2 col-md-4">
        <h4>Explore</h4>
        <?php foreach (array_slice($menus, 0, 8) as $menu): ?><a href="<?= e(app_url($menu['url'])) ?>"><?= e($menu['label']) ?></a><?php endforeach; ?>
      </div>
      <div class="col-lg-3 col-md-4">
        <h4>Contact</h4>
        <p>Greater Mohali</p>
        <a href="tel:7087140005">70871-40005</a>
        <a href="tel:8219726044">82197-26044</a>
        <a href="https://wa.me/917087140005" class="btn-3d mt-3"><i class="bi bi-whatsapp"></i> WhatsApp</a>
      </div>
      <div class="col-lg-3 col-md-4">
        <h4>Newsletter</h4>
        <form class="ajax-form" action="<?= e(app_url('api/newsletter')) ?>" method="post">
          <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
          <input class="form-control glass-input" name="email" type="email" placeholder="Email address" required>
          <button class="btn-3d mt-2 w-100" type="submit">Subscribe</button>
          <div class="form-result"></div>
        </form>
      </div>
    </div>
    <div class="footer-bottom">© <?= date('Y') ?> THE STATUS RESIDENCY. All rights reserved. <a href="<?= e(app_url('privacy-policy')) ?>">Privacy</a> <a href="<?= e(app_url('terms-conditions')) ?>">Terms</a></div>
  </div>
</footer>
<button class="floating-whatsapp btn-3d" onclick="location.href='https://wa.me/917087140005'"><i class="bi bi-whatsapp"></i></button>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
