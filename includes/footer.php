<footer class="fwm-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5"><a href="<?= e(url('index.php')) ?>" class="d-inline-block mb-3"><img class="fwm-logo-foot" src="<?= e(url('assets/images/logo-dark.png')) ?>" alt="Free Web Mart" width="176" height="52" loading="lazy"></a><p><?= e(SITE_TAGLINE) ?> Quality HTML templates and Elementor template kits, curated by us.</p></div>
      <div class="col-6 col-lg-3"><h6>Browse</h6><ul class="list-unstyled">
        <li><a href="<?= e(url('html-templates.php')) ?>">HTML Templates</a></li>
        <li><a href="<?= e(url('elementor-kits.php')) ?>">Elementor Kits</a></li></ul></div>
      <div class="col-6 col-lg-4"><h6>Company</h6><ul class="list-unstyled">
        <li><a href="<?= e(url('about.php')) ?>">About Us</a></li>
        <li><a href="<?= e(url('contact.php')) ?>">Contact Us</a></li></ul></div>
    </div>
    <div class="fwm-copy">© <?= date('Y') ?> Free Web Mart. All rights reserved.</div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body></html>
