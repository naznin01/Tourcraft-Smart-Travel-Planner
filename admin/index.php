<?php
require_once __DIR__ . '/_boot.php';

// Numbers from the stored procedure sp_admin_dashboard()
$st = $pdo->query("CALL sp_admin_dashboard()");
$stats = $st->fetch();
$st->closeCursor();
$packagesCount = (int)$pdo->query("SELECT COUNT(*) FROM packages")->fetchColumn();

// Bookings per trip-start month (last 6 months that have bookings)
$months = array_reverse($pdo->query("SELECT DATE_FORMAT(start_date, '%Y-%m') ym, COUNT(*) n FROM trips WHERE status = 'CONFIRMED' GROUP BY ym ORDER BY ym DESC LIMIT 6")->fetchAll());

// Popular destinations
$dest = $pdo->query("SELECT d.destination_name n, COUNT(*) c FROM trips t JOIN destinations d ON d.destination_id = t.destination_id WHERE t.status = 'CONFIRMED' GROUP BY d.destination_id ORDER BY c DESC")->fetchAll();
$recent = $pdo->query("SELECT t.trip_id, u.name, d.destination_name, p.package_name, t.start_date, t.final_cost, t.status
                       FROM trips t JOIN users u ON u.user_id = t.user_id JOIN destinations d ON d.destination_id = t.destination_id
                       LEFT JOIN packages p ON p.package_id = t.package_id ORDER BY t.trip_id DESC LIMIT 6")->fetchAll();

// ---- line chart (inline SVG) ----
$W = 560; $H = 220; $pl = 38; $pr = 14; $pt = 14; $pb = 30;
$top = max(2, (int)max(array_merge([1], array_map('intval', array_column($months, 'n')))));
$n = count($months);
$pts = [];
foreach ($months as $i => $m) {
    $x = $n > 1 ? $pl + $i * (($W - $pl - $pr) / ($n - 1)) : $W / 2;
    $y = $pt + ($H - $pt - $pb) * (1 - $m['n'] / $top);
    $pts[] = [round($x, 1), round($y, 1), $m];
}
$line = implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pts));
$area = $pts ? $pts[0][0] . ',' . ($H - $pb) . ' ' . $line . ' ' . end($pts)[0] . ',' . ($H - $pb) : '';

// ---- donut chart ----
$colors = ['#18b5a6', '#f2c879', '#5fb7ff', '#a78bfa', '#6b8f95'];
$totalB = array_sum(array_column($dest, 'c'));
$slices = array_slice($dest, 0, 4);
if (count($dest) > 4) $slices[] = ['n' => 'Others', 'c' => array_sum(array_column(array_slice($dest, 4), 'c'))];
$R = 52; $C = 2 * M_PI * $R; $off = 0;

adm_head('Overview', 'index.php', 'Travel stats and system summary');
?>
<section class="stats">
  <div class="card stat"><span>Total Bookings</span><strong><?= number_format((int)$stats['total_bookings']) ?></strong><small>Confirmed trips</small></div>
  <div class="card stat"><span>Total Users</span><strong><?= number_format((int)$stats['total_customers']) ?></strong><small>Customer accounts</small></div>
  <div class="card stat"><span>Total Revenue</span><strong><?= money($stats['total_revenue']) ?></strong><small>Average booking <?= money($stats['average_booking_cost']) ?></small></div>
  <div class="card stat"><span>Active Packages</span><strong><?= $packagesCount ?></strong><small>Listed for customers</small></div>
</section>

<section class="charts">
  <div class="card">
    <h2>Bookings Overview</h2>
    <?php if ($pts): ?>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Confirmed bookings per month">
      <defs><linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#18b5a6" stop-opacity=".45"/><stop offset="1" stop-color="#18b5a6" stop-opacity="0"/></linearGradient></defs>
      <?php for ($g = 0; $g <= 3; $g++): $gy = $pt + ($H - $pt - $pb) * $g / 3; ?>
        <line x1="<?= $pl ?>" x2="<?= $W - $pr ?>" y1="<?= $gy ?>" y2="<?= $gy ?>" stroke="#eaf6f41a"/>
        <text x="<?= $pl - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" fill="#9cc4c4" font-size="11"><?= round($top * (1 - $g / 3), 1) ?></text>
      <?php endfor; ?>
      <polygon points="<?= $area ?>" fill="url(#ga)"/>
      <polyline points="<?= $line ?>" fill="none" stroke="#18b5a6" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
      <?php foreach ($pts as $p): ?>
        <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="4" fill="#04202a" stroke="#18b5a6" stroke-width="2"><title><?= e(date('M Y', strtotime($p[2]['ym'] . '-01'))) ?>: <?= (int)$p[2]['n'] ?></title></circle>
        <text x="<?= $p[0] ?>" y="<?= $H - 8 ?>" text-anchor="middle" fill="#9cc4c4" font-size="11"><?= e(date('M', strtotime($p[2]['ym'] . '-01'))) ?></text>
      <?php endforeach; ?>
    </svg>
    <?php else: ?><p class="muted">No confirmed bookings yet.</p><?php endif; ?>
    <p class="muted small">By trip start month.</p>
  </div>

  <div class="card">
    <h2>Popular Destinations</h2>
    <?php if ($totalB): ?>
    <div class="donut-wrap">
      <svg class="donut" viewBox="0 0 140 140" role="img" aria-label="Bookings by destination">
        <circle cx="70" cy="70" r="<?= $R ?>" fill="none" stroke="#ffffff14" stroke-width="16"/>
        <?php foreach ($slices as $i => $s): $len = $C * $s['c'] / $totalB; ?>
          <circle cx="70" cy="70" r="<?= $R ?>" fill="none" stroke="<?= $colors[$i % 5] ?>" stroke-width="16"
                  stroke-dasharray="<?= round($len, 2) ?> <?= round($C - $len, 2) ?>" stroke-dashoffset="<?= round(-$off, 2) ?>" transform="rotate(-90 70 70)"/>
          <?php $off += $len; endforeach; ?>
        <text x="70" y="68" text-anchor="middle" fill="#eaf6f4" font-size="22" font-weight="700"><?= $totalB ?></text>
        <text x="70" y="86" text-anchor="middle" fill="#9cc4c4" font-size="10">Bookings</text>
      </svg>
      <ul class="legend">
        <?php foreach ($slices as $i => $s): ?><li><i style="background:<?= $colors[$i % 5] ?>"></i><?= e($s['n']) ?><b><?= round($s['c'] * 100 / $totalB) ?>%</b></li><?php endforeach; ?>
      </ul>
    </div>
    <?php else: ?><p class="muted">No data yet.</p><?php endif; ?>
  </div>
</section>

<section class="card">
  <div class="card-head"><h2>Recent Bookings</h2><a class="link" href="bookings.php">View all</a></div>
  <div class="tbl-scroll"><table class="tbl">
    <tr><th>ID</th><th>User</th><th>Destination</th><th>Package</th><th>Start date</th><th>Amount</th><th>Status</th></tr>
    <?php foreach ($recent as $r): ?>
      <tr><td>BK-<?= str_pad((string)$r['trip_id'], 4, '0', STR_PAD_LEFT) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['destination_name']) ?></td>
          <td><?= e($r['package_name'] ?? 'Custom plan') ?></td><td><?= date('j M Y', strtotime($r['start_date'])) ?></td><td><?= money($r['final_cost']) ?></td>
          <td><span class="pill p-<?= strtolower($r['status']) ?>"><?= e(ucfirst(strtolower($r['status']))) ?></span></td></tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="7" class="muted">No bookings yet.</td></tr><?php endif; ?>
  </table></div>
</section>
<?php adm_foot(); ?>
