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
      (SELECT COUNT(*) FROM moderation_requests WHERE request_type='property_report' AND status='open') AS open_reports,
      (SELECT COUNT(*) FROM rental_requests WHERE request_type='application') AS total_apps,
      (SELECT COUNT(*) FROM service_tickets WHERE ticket_source='tenant_maintenance' AND job_status != 'Resolved') AS open_tickets,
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
           (SELECT COUNT(*) FROM activity_logs sl WHERE sl.log_domain = 'analytics' AND sl.event_type = 'search' AND sl.district = p.district) AS search_hits,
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
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-shield-alt"></i> Platform Governance</span>
        <h2>Administrator Analytics &amp; Control Center</h2>
        <p>Live oversight of user verification, Kerala listing moderation, demand metrics, and rent volume.</p>
      </div>
      <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="?export=csv" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.14);color:#fff !important;border-color:rgba(255,255,255,0.3);"><i class="fas fa-download"></i> Export CSV</a>
        <button onclick="window.print()" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.14);color:#fff !important;border-color:rgba(255,255,255,0.3);"><i class="fas fa-print"></i> Print Report</button>
        <a href="<?= BASE_URL ?>/cron/daily_tasks.php" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-clock"></i> Run Daily Cron</a>
      </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:22px;">
      <div class="card stat-card"><div><div class="stat-lbl">Users (Own / Ten)</div><div class="stat-val"><?= (int)$kpi['total_users'] ?></div><small style="color:var(--text-muted);"><?= (int)$kpi['total_owners'] ?> / <?= (int)$kpi['total_tenants'] ?></small></div><div class="stat-icon" style="background:var(--primary-light);color:var(--primary);"><i class="fas fa-users"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Properties (Avail / Occ)</div><div class="stat-val"><?= (int)$kpi['total_props'] ?></div><small style="color:var(--text-muted);"><?= (int)$kpi['avail_props'] ?> / <?= (int)$kpi['occ_props'] ?></small></div><div class="stat-icon" style="background:rgba(33,122,75,0.14);color:var(--success);"><i class="fas fa-building"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Moderation / Reports</div><div class="stat-val"><?= (int)$kpi['pending_props'] ?> / <?= (int)$kpi['open_reports'] ?></div><small style="color:var(--text-muted);">Open Tickets: <?= (int)$kpi['open_tickets'] ?></small></div><div class="stat-icon" style="background:rgba(240,106,78,0.14);color:var(--coral);"><i class="fas fa-flag"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Verified Rent Volume</div><div class="stat-val" style="font-size:1.35rem;"><?= format_inr($kpi['total_rent_collected']) ?></div><small style="color:var(--text-muted);">Apps: <?= (int)$kpi['total_apps'] ?></small></div><div class="stat-icon" style="background:rgba(13,148,136,0.14);color:var(--teal);"><i class="fas fa-rupee-sign"></i></div></div>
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
  const readChartTheme = () => {
    const cs = getComputedStyle(document.documentElement);
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
      text: cs.getPropertyValue('--text-muted').trim() || (dark ? '#A3B5AC' : '#64746B'),
      grid: dark ? 'rgba(163, 181, 172, 0.14)' : 'rgba(29, 59, 47, 0.08)',
      bar: dark ? '#7CC4A0' : '#214E3D'
    };
  };
  let t = readChartTheme();
  const distChart = new Chart(document.getElementById('districtChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($distStats, 'district')) ?>,
      datasets: [{ label: 'Listings', data: <?= json_encode(array_map('intval', array_column($distStats, 'cnt'))) ?>, backgroundColor: t.bar, borderRadius: 8 }]
    },
    options: {
      plugins: { legend: { labels: { color: t.text } } },
      scales: {
        x: { ticks: { color: t.text }, grid: { color: t.grid } },
        y: { ticks: { color: t.text }, grid: { color: t.grid } }
      }
    }
  });
  const typeChart = new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($typeStats, 'property_type')) ?>,
      datasets: [{ data: <?= json_encode(array_map('intval', array_column($typeStats, 'cnt'))) ?>, backgroundColor: ['#214E3D','#F06A4E','#4F7B66','#D97706','#0D9488','#7CC4A0'] }]
    },
    options: {
      plugins: { legend: { labels: { color: t.text } } }
    }
  });
  window.addEventListener('sh:themechange', () => {
    t = readChartTheme();
    distChart.data.datasets[0].backgroundColor = t.bar;
    distChart.options.plugins.legend.labels.color = t.text;
    distChart.options.scales.x.ticks.color = t.text;
    distChart.options.scales.x.grid.color = t.grid;
    distChart.options.scales.y.ticks.color = t.text;
    distChart.options.scales.y.grid.color = t.grid;
    distChart.update();
    typeChart.options.plugins.legend.labels.color = t.text;
    typeChart.update();
  });
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

