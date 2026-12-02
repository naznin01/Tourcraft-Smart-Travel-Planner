<?php
require_once __DIR__ . '/_boot.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trip'], $_POST['status'])) {
    csrf_check();
    if (in_array($_POST['status'], ['CONFIRMED', 'CANCELLED'], true)) {
        $pdo->prepare("UPDATE trips SET status = ? WHERE trip_id = ?")->execute([$_POST['status'], (int)$_POST['trip']]);
        flash('Booking updated.');
    }
    header('Location: bookings.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '')); exit;
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);

$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? ''; $sort = $_GET['sort'] ?? 'id';
$sorts = ['id' => 't.trip_id', 'date' => 't.start_date', 'cost' => 't.final_cost', 'user' => 'u.name'];
$orderBy = $sorts[$sort] ?? 't.trip_id';
$dir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
$where = []; $args = [];
if ($q !== '') { $where[] = '(u.name LIKE ? OR d.destination_name LIKE ? OR p.package_name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if (in_array($status, ['CONFIRMED', 'CANCELLED'], true)) { $where[] = 't.status = ?'; $args[] = $status; }
$sql = "SELECT t.*, u.name, d.destination_name, p.package_name,
          (SELECT COUNT(*) FROM trip_activities ta WHERE ta.trip_id = t.trip_id) AS acts
        FROM trips t JOIN users u ON u.user_id = t.user_id JOIN destinations d ON d.destination_id = t.destination_id
        LEFT JOIN packages p ON p.package_id = t.package_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $orderBy $dir LIMIT 100";
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();

function sortlink($label, $key) {
    global $sort, $dir;
    $nd = ($sort === $key && $dir === 'DESC') ? 'asc' : 'desc';
    $a = array_filter(array_merge($_GET, ['sort' => $key, 'dir' => $nd]), fn($v) => $v !== '');
    return '<a class="sort ' . ($sort === $key ? 'on' : '') . '" href="bookings.php?' . e(http_build_query($a)) . '">' . e($label) . ($sort === $key ? ($dir === 'ASC' ? ' ↑' : ' ↓') : '') . '</a>';
}
adm_head('Bookings', 'bookings.php', count($rows) . ' shown');
?>
<?php if ($flash): ?><div class="flash" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="toolbar">
  <form class="filters" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search customer, destination or package" aria-label="Search">
    <select name="status" aria-label="Status"><option value="">Status: all</option>
      <option value="CONFIRMED" <?= $status === 'CONFIRMED' ? 'selected' : '' ?>>Confirmed</option><option value="CANCELLED" <?= $status === 'CANCELLED' ? 'selected' : '' ?>>Cancelled</option></select>
    <button class="btn small" type="submit">Apply</button>
    <?php if ($q !== '' || $status !== ''): ?><a class="link" href="bookings.php">Clear</a><?php endif; ?>
  </form>
</div>
<div class="card flush"><div class="tbl-scroll"><table class="tbl">
  <tr><th><?= sortlink('ID', 'id') ?></th><th><?= sortlink('Customer', 'user') ?></th><th>Destination</th><th>Package</th><th><?= sortlink('Start date', 'date') ?></th><th>People</th><th><?= sortlink('Amount', 'cost') ?></th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td>BK-<?= str_pad((string)$r['trip_id'], 4, '0', STR_PAD_LEFT) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['destination_name']) ?></td>
      <td><?= e($r['package_name'] ?? 'Custom plan') ?> <span class="muted small">· <?= (int)$r['acts'] ?> activities</span></td>
      <td><?= date('j M Y', strtotime($r['start_date'])) ?></td><td><?= (int)$r['people'] ?></td>
      <td><?php if ($r['discount_percent'] > 0): ?><s class="muted"><?= e(money($r['original_cost'])) ?></s> <?php endif; ?><?= e(money($r['final_cost'])) ?></td>
      <td><span class="pill p-<?= strtolower($r['status']) ?>"><?= e(ucfirst(strtolower($r['status']))) ?></span></td>
      <td class="acts"><form method="post" action="bookings.php<?= $_SERVER['QUERY_STRING'] ? '?' . e($_SERVER['QUERY_STRING']) : '' ?>"><?= csrf_field() ?>
        <input type="hidden" name="trip" value="<?= (int)$r['trip_id'] ?>">
        <?php if ($r['status'] === 'CONFIRMED'): ?><button class="link danger" name="status" value="CANCELLED">Cancel</button>
        <?php else: ?><button class="link" name="status" value="CONFIRMED">Reconfirm</button><?php endif; ?></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="muted">No bookings found.</td></tr><?php endif; ?>
</table></div></div>
<?php adm_foot(); ?>
