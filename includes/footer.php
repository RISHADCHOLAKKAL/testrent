<div class="compare-bar" id="compareBar">
  <span><strong id="compareCount">0</strong> properties selected</span>
  <a href="<?= BASE_URL ?>/public/compare.php" id="compareLink" class="btn btn-primary btn-sm">Compare Now</a>
  <button onclick="SmartHome.clearCompare()" class="btn btn-outline btn-sm" style="color:#fff;border-color:#475569;background:transparent;">Clear</button>
</div>

<footer class="footer">
  <div class="container">
    <div class="grid grid-4">
      <div>
        <h4><i class="fas fa-home"></i> Smart Home</h4>
        <p style="font-size:0.88rem;color:#94a3b8;">AI-Powered Property Rental &amp; Management System. Transparent listings, KSEB duplicate protection, digital lifecycle tracking, and smart rent intelligence.</p>
      </div>
      <div>
        <h4>Explore</h4>
        <p><a href="<?= BASE_URL ?>/public/browse.php">Browse Properties</a></p>
        <p><a href="<?= BASE_URL ?>/public/compare.php">Compare Properties</a></p>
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
        <h4>Legal</h4>
        <p><a href="<?= BASE_URL ?>/public/privacy.php">Privacy Policy</a></p>
        <p><a href="<?= BASE_URL ?>/public/terms.php">Terms &amp; Conditions</a></p>
      </div>
    </div>
    <div style="border-top:1px solid #334155;margin-top:28px;padding-top:18px;font-size:0.84rem;color:#94a3b8;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <span>&copy; <?= date('Y') ?> Smart Home Property Management Platform.</span>
      <span>Built with PHP, MySQL &amp; Python Scikit-learn</span>
    </div>
  </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>

