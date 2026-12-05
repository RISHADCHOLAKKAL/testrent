<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('admin');
$pdo = getDB();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="smart_home_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Property ID', 'Title', 'District', 'Locality', 'Type', 'Rent', 'Lifecycle Status', 'Views']);
    $rows = $pdo->query('SELECT id, title, district, locality, property_type, monthly_rent, lifecycle_status, views_count FROM properties ORDER BY id DESC');
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

$kpi = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM users) AS total_users,
      (SELECT COUNT(*) FROM users WHERE role='owner' OR can_be_owner=1) AS total_owners,
      (SELECT COUNT(*) FROM users WHERE role='tenant' OR can_be_tenant=1) AS total_tenants,
      (SELECT COUNT(*) FROM users WHERE status='suspended') AS suspended_users,
      (SELECT COUNT(*) FROM properties) AS total_props,
      (SELECT COUNT(*) FROM properties WHERE lifecycle_status='AVAILABLE') AS avail_props,
      (SELECT COUNT(*) FROM properties WHERE lifecycle_status='OCCUPIED') AS occ_props,
      (SELECT COUNT(*) FROM properties WHERE approval_status IN ('pending','flagged')) AS pending_props,
      (SELECT COUNT(*) FROM property_reports WHERE status='open') AS open_reports,
      (SELECT COUNT(*) FROM rental_applications) AS total_apps,
      (SELECT COUNT(*) FROM maintenance_tickets WHERE status != 'Resolved') AS open_tickets,
      (SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='paid') AS total_rent_collected
")->fetch();

// District-wise listings
$distStats = $pdo->query('SELECT district, COUNT(*) AS cnt FROM properties GROUP BY district ORDER BY cnt DESC LIMIT 8')->fetchAll();

// Property types
$typeStats = $pdo->query('SELECT property_type, COUNT(*) AS cnt FROM properties GROUP BY property_type')->fetchAll();

// Rental Demand Analytics by locality (searches + views)
$demandRows = $pdo->query("
    SELECT p.district, p.locality,
           SUM(p.views_count) AS total_views,
           (SELECT COUNT(*) FROM search_logs sl WHERE sl.district = p.district) AS search_hits,
           COUNT(p.id) AS supply_count
    FROM properties p
    GROUP BY p.district, p.locality
    ORDER BY (SUM(p.views_count) + search_hits) DESC
    LIMIT 8
")->fetchAll();

$loadCharts = true;
$dashSection = 'admin';
$activeMenu = 'dashboard';
$pageTitle = 'Admin Dashboard & Analytics – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
      <h2 style="margin:0;">Administrator Analytics &amp; Control Center</h2>
      <div class="no-print" style="display:flex;gap:8px;">
        <a href="?export=csv" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> Export CSV</a>
        <button onclick="window.print()" class="btn btn-outline btn-sm"><i class="fas fa-print"></i> Print Report</button>
        <a href="<?= BASE_URL ?>/cron/daily_tasks.php" target="_blank" class="btn btn-accent btn-sm"><i class="fas fa-clock"></i> Run Daily Cron</a>
      </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:22px;">
      <div class="card stat-card"><div><div class="stat-lbl">Users (Own / Ten)</div><div class="stat-val"><?= (int)$kpi['total_users'] ?></div><small><?= (int)$kpi['total_owners'] ?> / <?= (int)$kpi['total_tenants'] ?></small></div><div class="stat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="fas fa-users"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Properties (Avail / Occ)</div><div class="stat-val"><?= (int)$kpi['total_props'] ?></div><small><?= (int)$kpi['avail_props'] ?> / <?= (int)$kpi['occ_props'] ?></small></div><div class="stat-icon" style="background:#dcfce7;color:#166534;"><i class="fas fa-building"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Moderation / Reports</div><div class="stat-val"><?= (int)$kpi['pending_props'] ?> / <?= (int)$kpi['open_reports'] ?></div><small>Open Tickets: <?= (int)$kpi['open_tickets'] ?></small></div><div class="stat-icon" style="background:#fee2e2;color:#991b1b;"><i class="fas fa-flag"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Verified Rent Volume</div><div class="stat-val" style="font-size:1.35rem;"><?= format_inr($kpi['total_rent_collected']) ?></div><small>Apps: <?= (int)$kpi['total_apps'] ?></small></div><div class="stat-icon" style="background:#ccfbf1;color:#115e59;"><i class="fas fa-rupee-sign"></i></div></div>
    </div>

    <div class="grid grid-2" style="margin-bottom:22px;">
      <div class="card">
        <h3 style="margin-top:0;">District-Wise Listings</h3>
        <canvas id="districtChart" height="180"></canvas>
      </div>
      <div class="card">
        <h3 style="margin-top:0;">Property Types Distribution</h3>
        <canvas id="typeChart" height="180"></canvas>
      </div>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Rental Demand Analytics (Statistical Baseline)</h3>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>District</th><th>Locality</th><th>Listings</th><th>Total Views</th><th>Search Hits</th><th>Demand Level</th></tr></thead>
          <tbody>
            <?php foreach ($demandRows as $dr):
              $score = (int)$dr['total_views'] + ((int)$dr['search_hits'] * 5);
              $lvl = $score >= 150 ? ['High', 'danger'] : ($score >= 60 ? ['Moderate', 'warning'] : ['Low', 'info']);
            ?>
              <tr>
                <td><?= e($dr['district']) ?></td>
                <td><?= e($dr['locality']) ?></td>
                <td><?= (int)$dr['supply_count'] ?></td>
                <td><?= (int)$dr['total_views'] ?></td>
                <td><?= (int)$dr['search_hits'] ?></td>
                <td><span class="badge badge-<?= $lvl[1] ?>"><?= $lvl[0] ?> Demand</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  new Chart(document.getElementById('districtChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($distStats, 'district')) ?>,
      datasets: [{ label: 'Listings', data: <?= json_encode(array_map('intval', array_column($distStats, 'cnt'))) ?>, backgroundColor: '#2563eb' }]
    }
  });
  new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($typeStats, 'property_type')) ?>,
      datasets: [{ data: <?= json_encode(array_map('intval', array_column($typeStats, 'cnt'))) ?>, backgroundColor: ['#2563eb','#0d9488','#d97706','#16a34a','#dc2626','#6366f1'] }]
    }
  });
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

