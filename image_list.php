<?php
require_once 'includes/auth.php';
$title = 'Image checklist | TourCraft';
$groups = [
    ['Destinations', 'assets/img/destinations/', "SELECT destination_name FROM destinations ORDER BY 1"],
    ['Hotels',       'assets/img/hotels/',       "SELECT hotel_name FROM hotels ORDER BY 1"],
    ['Activities',   'assets/img/activities/',   "SELECT activity_name FROM activities ORDER BY 1"],
];
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/pages.css">
<main class="wrap">
  <h1>Image checklist</h1>
  <p class="muted">Put each photo (.jpg, .jpeg, .png or .webp) in the folder shown. Only the name before the dot must match. Missing photos show a teal gradient.</p>
  <?php foreach ($groups as [$label, $folder, $sql]): ?>
    <h2><?= e($label) ?></h2>
    <div class="table-scroll"><table class="trips">
      <tr><th>Name</th><th>Save as</th><th></th></tr>
      <?php foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $name):
          $base = $folder . slug($name); $file = $base . '.jpg'; $ok = false;
          foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) { if (is_file(__DIR__ . '/' . $base . '.' . $x)) { $ok = true; break; } } ?>
        <tr><td><?= e($name) ?></td><td><?= e($file) ?></td><td class="<?= $ok ? 'st-CONFIRMED' : 'st-CANCELLED' ?>"><?= $ok ? 'Added' : 'Missing' ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  <?php endforeach; ?>
  <h2>Packages</h2>
  <p class="muted">Package photos are named by package number (Bangla names cannot be used in file names). Without one, the destination photo is used.</p>
  <div class="table-scroll"><table class="trips">
    <tr><th>Package</th><th>Save as</th><th></th></tr>
    <?php foreach ($pdo->query("SELECT package_id, package_name FROM packages ORDER BY package_id")->fetchAll() as $pk):
        $base = 'assets/img/packages/package-' . (int)$pk['package_id']; $ok = false;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) { if (is_file(__DIR__ . '/' . $base . '.' . $x)) { $ok = true; break; } } ?>
      <tr><td><?= e($pk['package_name']) ?></td><td><?= e($base) ?>.jpg</td><td class="<?= $ok ? 'st-CONFIRMED' : 'st-CANCELLED' ?>"><?= $ok ? 'Added' : 'Missing' ?></td></tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Day photos (itinerary)</h2>
  <p class="muted">Name them place-1, place-2, place-3 ... in assets/img/days/. Day 1 uses -1, Day 2 uses -2 and so on (they repeat if the trip is longer).</p>
  <div class="table-scroll"><table class="trips">
    <tr><th>Destination</th><th>Save as</th><th>Found</th></tr>
    <?php foreach ($pdo->query("SELECT destination_name FROM destinations ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN) as $name):
        $n = count(glob(__DIR__ . '/assets/img/days/' . slug($name) . '-*.*') ?: []); ?>
      <tr><td><?= e($name) ?></td><td>assets/img/days/<?= e(slug($name)) ?>-1.jpg, -2.jpg, -3.jpg ...</td><td class="<?= $n ? 'st-CONFIRMED' : 'st-CANCELLED' ?>"><?= $n ?> found</td></tr>
    <?php endforeach; ?>
  </table></div>
</main>
<?php include 'includes/footer.php'; ?>
