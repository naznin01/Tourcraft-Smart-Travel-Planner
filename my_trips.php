<?php
require_once 'includes/auth.php';
require_role('CUSTOMER');
$uid = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    $pdo->prepare("UPDATE trips SET status = 'CANCELLED' WHERE trip_id = ? AND user_id = ?")
        ->execute([(int)$_POST['cancel'], $uid]);
    header('Location: my_trips.php'); exit;
}

$st = $pdo->prepare("SELECT t.*, d.destination_name, p.package_name
                     FROM trips t
                     JOIN destinations d ON d.destination_id = t.destination_id
                     LEFT JOIN packages p ON p.package_id = t.package_id
                     WHERE t.user_id = ? ORDER BY t.start_date DESC");
$st->execute([$uid]);
$trips = $st->fetchAll();
$st = $pdo->prepare("SELECT fn_user_total_spent(?)");
$st->execute([$uid]);
$spent = $st->fetchColumn();

$title = 'My Trips | TourCraft';
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/pages.css">
<main class="wrap">
  <h1>My Trips</h1>
  <p class="muted">Total spent on confirmed trips: <strong><?= money($spent) ?></strong></p>
  <?php if (isset($_GET['booked'])): ?><p class="flash">Your trip is booked.</p><?php endif; ?>

  <?php if (!$trips): ?>
    <p class="flash">No trips yet. <a href="packages.php" style="color:var(--teal)">Browse packages</a></p>
  <?php else: ?>
  <div class="table-scroll">
  <table class="trips">
    <tr><th>Trip</th><th>Destination</th><th>Start</th><th>People</th><th>Cost</th><th>Status</th><th></th></tr>
    <?php foreach ($trips as $t): ?>
      <tr>
        <td><?= e($t['package_name'] ?? 'Custom plan') ?></td>
        <td><?= e($t['destination_name']) ?></td>
        <td><?= date('j M Y', strtotime($t['start_date'])) ?></td>
        <td><?= (int)$t['people'] ?></td>
        <td>
          <?php if ($t['discount_percent'] > 0): ?><s class="muted"><?= money($t['original_cost']) ?></s> <?php endif; ?>
          <?= money($t['final_cost']) ?>
          <?php if ($t['discount_percent'] > 0): ?><span class="muted">(<?= (float)$t['discount_percent'] ?>% off)</span><?php endif; ?>
        </td>
        <td class="st-<?= e($t['status']) ?>"><?= e($t['status']) ?></td>
        <td>
          <?php if ($t['status'] === 'CONFIRMED' && $t['start_date'] >= date('Y-m-d')): ?>
            <form method="post" onsubmit="return confirm('Cancel this trip?')">
              <button class="btn btn-ghost btn-sm" name="cancel" value="<?= (int)$t['trip_id'] ?>">Cancel</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>
