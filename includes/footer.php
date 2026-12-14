<div class="compare-bar" id="compareBar">
  <span><strong id="compareCount">0</strong> properties selected</span>
  <a href="<?= BASE_URL ?>/public/compare.php" id="compareLink" class="btn btn-primary btn-sm">Compare Now</a>
  <button onclick="SmartHome.clearCompare()" class="btn btn-outline btn-sm" style="color:#fff !important;border-color:#4F7B66;background:transparent;">Clear</button>
</div>

<footer class="footer">
  <div class="container">
    <div class="grid grid-4">
      <div>
        <h4><i class="fas fa-home" style="color:var(--coral);"></i> Smart Home</h4>
        <p style="font-size:0.88rem;color:#B4C9BE;">Better Homes. Stronger Communities. AI-powered Kerala property rental &amp; management with KSEB duplicate protection and e-agreements.</p>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:12px;">
          <span class="badge" style="background:rgba(255,255,255,0.1);color:#D5E2DB;">KSEB Verified</span>
          <span class="badge" style="background:rgba(255,255,255,0.1);color:#D5E2DB;">25k ML AI</span>
          <span class="badge" style="background:rgba(255,255,255,0.1);color:#D5E2DB;">E-Sign Ready</span>
        </div>
      </div>
      <div>
        <h4>Explore</h4>
        <p><a href="<?= BASE_URL ?>/public/browse.php">Browse Properties</a></p>
        <p><a href="<?= BASE_URL ?>/public/compare.php">Compare Properties</a></p>
        <p><a href="<?= BASE_URL ?>/public/services.php">Verified Service Directory</a></p>
        <p><a href="<?= BASE_URL ?>/public/calculators.php">Affordability &amp; Yield Tools</a></p>
        <p><a href="<?= BASE_URL ?>/public/locality_info.php">Locality &amp; Risk Guide</a></p>
      </div>
      <div>
        <h4>Company &amp; Help</h4>
        <p><a href="<?= BASE_URL ?>/public/about.php">About Us</a></p>
        <p><a href="<?= BASE_URL ?>/public/faq.php">FAQ</a></p>
        <p><a href="<?= BASE_URL ?>/public/contact.php">Contact Support</a></p>
      </div>
      <div>
        <h4>Your Dream Home</h4>
        <p style="font-size:0.85rem;color:#B4C9BE;">Ready to find your next home or list a verified property?</p>
        <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-primary btn-sm">Explore Now &rarr;</a>
      </div>
    </div>
    <div style="border-top:1px solid #2A5745;margin-top:28px;padding-top:18px;font-size:0.82rem;color:#9DB8AA;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <span>&copy; <?= date('Y') ?> Smart Home Property Management Platform.</span>
      <span><a href="<?= BASE_URL ?>/public/privacy.php">Privacy Policy</a> &bull; <a href="<?= BASE_URL ?>/public/terms.php">Terms &amp; Conditions</a></span>
    </div>
  </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= @filemtime(ROOT_PATH . '/assets/js/app.js') ?: '3.0' ?>"></script>
</body>
</html>
