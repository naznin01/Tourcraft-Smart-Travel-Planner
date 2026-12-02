<?php
require_once __DIR__ . '/_boot.php';
$dests = "SELECT destination_id v, destination_name l FROM destinations ORDER BY destination_name";
$cfg = [
  'title' => 'Packages', 'singular' => 'package', 'table' => 'packages', 'pk' => 'package_id',
  'from' => 'packages p JOIN destinations d ON d.destination_id = p.destination_id LEFT JOIN hotels h ON h.hotel_id = p.hotel_id',
  'cols' => 'p.*, d.destination_name, h.hotel_name, (SELECT COUNT(*) FROM package_activities pa WHERE pa.package_id = p.package_id) AS acts',
  'search' => ['p.package_name', 'd.destination_name', 'p.trip_type'],
  'filters' => ['destination' => ['label' => 'Destination', 'col' => 'p.destination_id', 'ref' => $dests]],
  'sorts' => ['name' => 'p.package_name', 'dest' => 'd.destination_name', 'days' => 'p.duration', 'price' => 'p.base_cost'], 'default_sort' => 'name',
  'columns' => [['package_name', 'Package', 'text', 'name'], ['destination_name', 'Destination', 'text', 'dest'], ['hotel_name', 'Hotel'], ['duration', 'Days', 'text', 'days'], ['acts', 'Activities'], ['base_cost', 'Price / person', 'money', 'price']],
  'fields' => [
    ['name' => 'destination_id', 'label' => 'Destination', 'type' => 'select', 'ref' => $dests, 'required' => true],
    ['name' => 'hotel_id', 'label' => 'Hotel', 'type' => 'select', 'ref' => "SELECT h.hotel_id v, CONCAT(h.hotel_name, ' (', d.destination_name, ')') l FROM hotels h JOIN destinations d ON d.destination_id = h.destination_id ORDER BY d.destination_name, h.hotel_name", 'hint' => 'Must be a hotel in the same destination.'],
    ['name' => 'package_name', 'label' => 'Package name', 'type' => 'text', 'required' => true, 'maxlen' => 150],
    ['name' => 'trip_type', 'label' => 'Trip type', 'type' => 'text', 'maxlen' => 80, 'suggest' => "SELECT DISTINCT trip_type FROM packages WHERE trip_type IS NOT NULL ORDER BY 1"],
    ['name' => 'duration', 'label' => 'Duration (days)', 'type' => 'number', 'min' => 1, 'max' => 30, 'step' => '1', 'required' => true],
    ['name' => 'base_cost', 'label' => 'Price per person (৳)', 'type' => 'number', 'min' => 0, 'step' => '1', 'required' => true],
  ],
  'validate' => function ($v, $pdo) {
    if (!empty($v['hotel_id'])) {
        $st = $pdo->prepare("SELECT destination_id FROM hotels WHERE hotel_id = ?"); $st->execute([$v['hotel_id']]);
        if ((string)$st->fetchColumn() !== (string)$v['destination_id']) return 'The hotel must be in the same destination as the package.';
    }
    return '';
  },
  'form_extra' => function ($pdo, $id, $vals) {
    $sel = isset($_POST['save']) ? array_map('intval', $_POST['pa'] ?? []) : [];
    if (!isset($_POST['save']) && $id) { $st = $pdo->prepare("SELECT activity_id FROM package_activities WHERE package_id = ?"); $st->execute([$id]); $sel = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)); }
    $groups = [];
    foreach ($pdo->query("SELECT a.activity_id, a.activity_name, a.base_cost, a.destination_id, d.destination_name FROM activities a JOIN destinations d ON d.destination_id = a.destination_id ORDER BY d.destination_name, a.activity_name")->fetchAll() as $a) $groups[$a['destination_id']][] = $a;
    ?>
    <div class="pa"><h3>Included activities</h3><p class="muted small">Only activities of the chosen destination are shown.</p>
    <?php foreach ($groups as $did => $list): ?>
      <fieldset class="pa-group" data-dest="<?= (int)$did ?>"><legend><?= e($list[0]['destination_name']) ?></legend>
        <?php foreach ($list as $a): ?><label class="check"><input type="checkbox" name="pa[]" value="<?= (int)$a['activity_id'] ?>" <?= in_array((int)$a['activity_id'], $sel, true) ? 'checked' : '' ?>> <?= e($a['activity_name']) ?> <span class="muted">(<?= e(money($a['base_cost'])) ?>)</span></label><?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?></div>
    <script>
    (function () {
      var sel = document.getElementById('f-destination_id'), groups = document.querySelectorAll('.pa-group');
      function show(reset) { groups.forEach(function (g) { var on = g.dataset.dest === sel.value; g.hidden = !on; if (!on && reset) g.querySelectorAll('input').forEach(function (i) { i.checked = false; }); }); }
      sel.addEventListener('change', function () { show(true); }); show(false);
    })();
    </script>
    <?php
  },
  'after_save' => function ($pdo, $id) {
    $pdo->prepare("DELETE FROM package_activities WHERE package_id = ?")->execute([$id]);
    $ins = $pdo->prepare("INSERT IGNORE INTO package_activities (package_id, activity_id) VALUES (?, ?)");
    foreach (array_unique(array_map('intval', $_POST['pa'] ?? [])) as $a) $ins->execute([$id, $a]);
  },
];
include __DIR__ . '/_crud.php';
