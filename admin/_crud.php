<?php
// One screen for list + search + filter + sort + add + edit + delete.
// A small page (e.g. hotels.php) fills the $cfg array and includes this file.
require_once __DIR__ . '/_boot.php';

$table = $cfg['table']; $pk = $cfg['pk'];
$canAdd = $cfg['can_add'] ?? true;
$canDel = $cfg['can_delete'] ?? true;
$self = basename($_SERVER['PHP_SELF']);
$action = $_GET['a'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$errors = []; $formVals = [];
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);

function qs(array $over = []): string {
    $q = array_merge($_GET, $over); unset($q['a'], $q['id']);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return $q ? '?' . http_build_query($q) : '';
}
function field_options(PDO $pdo, array $f): array {
    if (isset($f['ref'])) return array_map(fn($r) => [(string)$r['v'], $r['l']], $pdo->query($f['ref'])->fetchAll());
    return array_map(fn($o) => [(string)$o, $o], $f['options'] ?? []);
}
function fmt(array $row, array $c): string {
    $v = $row[$c[0]] ?? null; $t = $c[2] ?? 'text';
    if ($v === null || $v === '') return '<span class="muted">—</span>';
    switch ($t) {
        case 'money':   return e(money($v));
        case 'percent': return e((float)$v . '%');
        case 'date':    return e(date('j M Y', strtotime($v)));
        case 'bool':    return $v ? '<span class="pill p-confirmed">Active</span>' : '<span class="pill p-off">Off</span>';
        case 'pill':    return '<span class="pill p-' . e(strtolower($v)) . '">' . e(ucfirst(strtolower($v))) . '</span>';
        default:        return e(mb_strimwidth((string)$v, 0, 70, '…'));
    }
}
// Reads and checks the posted form. Returns [values to save, error list].
function read_fields(PDO $pdo, array $fields, int $editId): array {
    $vals = []; $err = [];
    foreach ($fields as $f) {
        $n = $f['name']; $t = $f['type'] ?? 'text'; $req = !empty($f['required']); $lab = $f['label'];
        $raw = $_POST[$n] ?? '';
        $raw = is_string($raw) ? trim($raw) : '';
        if ($t === 'checkbox') { $vals[$n] = isset($_POST[$n]) ? 1 : 0; continue; }
        if ($t === 'password') {
            if ($raw === '') { if ($req && !$editId) $err[] = "$lab is required."; continue; }
            if (strlen($raw) < 6) { $err[] = "$lab must be at least 6 characters."; continue; }
            $vals[$n] = password_hash($raw, PASSWORD_DEFAULT); continue;
        }
        if ($raw === '') { if ($req) $err[] = "$lab is required."; $vals[$n] = null; continue; }
        if ($t === 'number') {
            if (!is_numeric($raw)) { $err[] = "$lab must be a number."; continue; }
            if (isset($f['min']) && $raw < $f['min']) { $err[] = "$lab must be at least {$f['min']}."; continue; }
            if (isset($f['max']) && $raw > $f['max']) { $err[] = "$lab must be at most {$f['max']}."; continue; }
        } elseif ($t === 'select') {
            if (!in_array($raw, array_column(field_options($pdo, $f), 0), true)) { $err[] = "Please choose a valid $lab."; continue; }
        } elseif ($t === 'date') {
            $d = DateTime::createFromFormat('Y-m-d', $raw);
            if (!$d || $d->format('Y-m-d') !== $raw) { $err[] = "$lab must be a valid date."; continue; }
        } elseif ($t === 'email') {
            if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) { $err[] = "Please enter a valid email."; continue; }
        }
        if (isset($f['maxlen']) && mb_strlen($raw) > $f['maxlen']) { $err[] = "$lab is too long."; continue; }
        $vals[$n] = $raw;
    }
    return [$vals, $err];
}

// ---------- delete ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && $canDel) {
    csrf_check();
    $did = (int)$_POST['delete'];
    $block = isset($cfg['delete_guard']) ? $cfg['delete_guard']($did) : '';
    if ($block) flash($block, 'err');
    else {
        try { $pdo->prepare("DELETE FROM $table WHERE $pk = ?")->execute([$did]); flash('Deleted.'); }
        catch (PDOException $ex) { flash('Cannot delete this record because other records still use it (for example bookings, packages or hotels).', 'err'); }
    }
    header('Location: ' . $self . qs()); exit;
}

// ---------- save ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    csrf_check();
    $editId = (int)($_POST['id'] ?? 0);
    if (!$editId && !$canAdd) die('Not allowed.');
    [$vals, $errors] = read_fields($pdo, $cfg['fields'], $editId);
    if (!$errors && isset($cfg['validate'])) { $m = $cfg['validate']($vals, $pdo, $editId); if ($m) $errors[] = $m; }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $cols = array_keys($vals);
            if ($editId) {
                $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
                $pdo->prepare("UPDATE $table SET $set WHERE $pk = ?")->execute([...array_values($vals), $editId]);
                $saved = $editId;
            } else {
                $ph = implode(', ', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO $table (" . implode(', ', $cols) . ") VALUES ($ph)")->execute(array_values($vals));
                $saved = (int)$pdo->lastInsertId();
            }
            if (isset($cfg['after_save'])) $cfg['after_save']($pdo, $saved);
            $pdo->commit();
            flash($editId ? 'Changes saved.' : 'Added.');
            header('Location: ' . $self . qs()); exit;
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getCode() === '23000' ? 'That value already exists, or it points to a record that is missing.' : 'Could not save. Please check the values.';
        }
    }
    $action = $editId ? 'edit' : 'new'; $id = $editId; $formVals = $_POST;
}

// ---------- add / edit form ----------
if ($action === 'new' || $action === 'edit') {
    if ($action === 'new' && !$canAdd) { header('Location: ' . $self); exit; }
    if ($action === 'edit' && !$formVals) {
        $st = $pdo->prepare("SELECT * FROM $table WHERE $pk = ?"); $st->execute([$id]);
        $formVals = $st->fetch() ?: [];
        if (!$formVals) { flash('Record not found.', 'err'); header('Location: ' . $self); exit; }
    }
    adm_head(($action === 'edit' ? 'Edit ' : 'Add ') . $cfg['singular'], $self);
    ?>
    <form class="card form" method="post" action="<?= e($self . qs()) ?>">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $action === 'edit' ? $id : 0 ?>">
      <?php if ($errors): ?><div class="flash err" role="alert"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
      <div class="fgrid">
      <?php foreach ($cfg['fields'] as $f):
          $n = $f['name']; $t = $f['type'] ?? 'text'; $val = $formVals[$n] ?? ''; $req = !empty($f['required']) && !($t === 'password' && $action === 'edit'); ?>
        <div class="fld <?= !empty($f['wide']) ? 'wide' : '' ?>">
          <label for="f-<?= $n ?>"><?= e($f['label']) ?><?= $req ? ' *' : '' ?></label>
          <?php if ($t === 'textarea'): ?>
            <textarea id="f-<?= $n ?>" name="<?= $n ?>" rows="4"><?= e($val) ?></textarea>
          <?php elseif ($t === 'select'): ?>
            <select id="f-<?= $n ?>" name="<?= $n ?>" <?= $req ? 'required' : '' ?>>
              <option value=""><?= $req ? 'Select…' : '— none —' ?></option>
              <?php foreach (field_options($pdo, $f) as [$ov, $ol]): ?><option value="<?= e($ov) ?>" <?= (string)$val === $ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
            </select>
          <?php elseif ($t === 'checkbox'): ?>
            <label class="check"><input id="f-<?= $n ?>" type="checkbox" name="<?= $n ?>" value="1" <?= $val ? 'checked' : '' ?>> <?= e($f['hint'] ?? 'Yes') ?></label>
          <?php else: ?>
            <input id="f-<?= $n ?>" name="<?= $n ?>" type="<?= $t === 'number' ? 'number' : ($t === 'date' ? 'date' : ($t === 'password' ? 'password' : ($t === 'email' ? 'email' : 'text'))) ?>"
                   value="<?= $t === 'password' ? '' : e($val) ?>" <?= $req ? 'required' : '' ?>
                   <?= isset($f['min']) ? 'min="' . $f['min'] . '"' : '' ?> <?= isset($f['max']) ? 'max="' . $f['max'] . '"' : '' ?> <?= isset($f['step']) ? 'step="' . $f['step'] . '"' : '' ?>
                   <?= isset($f['suggest']) ? 'list="dl-' . $n . '"' : '' ?> <?= $t === 'password' ? 'autocomplete="new-password"' : '' ?>>
            <?php if (isset($f['suggest'])): ?><datalist id="dl-<?= $n ?>"><?php foreach ($pdo->query($f['suggest'])->fetchAll(PDO::FETCH_COLUMN) as $sv): ?><option value="<?= e($sv) ?>"><?php endforeach; ?></datalist><?php endif; ?>
          <?php endif; ?>
          <?php if (!empty($f['hint']) && $t !== 'checkbox'): ?><small><?= e($f['hint']) ?></small><?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
      <?php if (isset($cfg['form_extra'])) $cfg['form_extra']($pdo, $id, $formVals); ?>
      <div class="form-actions"><button class="btn" type="submit" name="save" value="1">Save</button><a class="btn ghost" href="<?= e($self . qs()) ?>">Cancel</a></div>
    </form>
    <?php
    adm_foot(); exit;
}

// ---------- list ----------
$qv = trim($_GET['q'] ?? '');
$sortKey = $_GET['sort'] ?? '';
if (!isset($cfg['sorts'][$sortKey])) $sortKey = $cfg['default_sort'];
$dir = isset($_GET['dir']) ? (($_GET['dir'] === 'desc') ? 'DESC' : 'ASC') : ($cfg['default_dir'] ?? 'ASC');
$where = []; $args = [];
if ($qv !== '' && !empty($cfg['search'])) {
    $parts = []; foreach ($cfg['search'] as $c) { $parts[] = "$c LIKE ?"; $args[] = "%$qv%"; }
    $where[] = '(' . implode(' OR ', $parts) . ')';
}
foreach (($cfg['filters'] ?? []) as $key => $f) {
    $v = $_GET[$key] ?? '';
    if ($v !== '') { $where[] = "{$f['col']} = ?"; $args[] = $v; }
}
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT COUNT(*) FROM {$cfg['from']}$w"); $st->execute($args);
$total = (int)$st->fetchColumn();
$per = 20; $pages = max(1, (int)ceil($total / $per));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$sql = "SELECT {$cfg['cols']} FROM {$cfg['from']}$w ORDER BY {$cfg['sorts'][$sortKey]} $dir LIMIT $per OFFSET " . (($page - 1) * $per);
$st = $pdo->prepare($sql); $st->execute($args);
$rows = $st->fetchAll();

adm_head($cfg['title'], $self, $total . ' ' . ($total === 1 ? $cfg['singular'] : $cfg['plural'] ?? $cfg['singular'] . 's'));
?>
<?php if ($flash): ?><div class="flash <?= $flash[1] === 'err' ? 'err' : '' ?>" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="toolbar">
  <form class="filters" method="get">
    <input type="search" name="q" value="<?= e($qv) ?>" placeholder="Search…" aria-label="Search">
    <?php foreach (($cfg['filters'] ?? []) as $key => $f): ?>
      <select name="<?= $key ?>" aria-label="<?= e($f['label']) ?>"><option value=""><?= e($f['label']) ?>: all</option>
        <?php foreach (field_options($pdo, $f) as [$ov, $ol]): ?><option value="<?= e($ov) ?>" <?= ($_GET[$key] ?? '') === $ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
      </select>
    <?php endforeach; ?>
    <button class="btn small" type="submit">Apply</button>
    <?php if ($where): ?><a class="link" href="<?= e($self) ?>">Clear</a><?php endif; ?>
  </form>
  <?php if ($canAdd): ?><a class="btn" href="<?= e($self . qs(['a' => 'new'])) . (qs() ? '&' : '?') . 'a=new' ?>">+ Add <?= e($cfg['singular']) ?></a><?php endif; ?>
</div>

<div class="card flush"><div class="tbl-scroll"><table class="tbl">
  <tr>
    <?php foreach ($cfg['columns'] as $c): $sk = $c[3] ?? null; ?>
      <th><?php if ($sk): $nd = ($sortKey === $sk && $dir === 'ASC') ? 'desc' : 'asc'; ?>
        <a class="sort <?= $sortKey === $sk ? 'on' : '' ?>" href="<?= e($self . qs(['sort' => $sk, 'dir' => $nd, 'page' => 1])) ?>"><?= e($c[1]) ?><?= $sortKey === $sk ? ($dir === 'ASC' ? ' ↑' : ' ↓') : '' ?></a>
      <?php else: ?><?= e($c[1]) ?><?php endif; ?></th>
    <?php endforeach; ?>
    <th></th>
  </tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <?php foreach ($cfg['columns'] as $c): ?><td><?= fmt($r, $c) ?></td><?php endforeach; ?>
      <td class="acts">
        <a class="link" href="<?= e($self . qs()) . (qs() ? '&' : '?') . 'a=edit&id=' . (int)$r[$pk] ?>">Edit</a>
        <?php if ($canDel): ?>
        <form method="post" action="<?= e($self . qs()) ?>" onsubmit="return confirm('Delete this record?')"><?= csrf_field() ?><button class="link danger" name="delete" value="<?= (int)$r[$pk] ?>">Delete</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="<?= count($cfg['columns']) + 1 ?>" class="muted">Nothing found.</td></tr><?php endif; ?>
</table></div></div>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a href="<?= e($self . qs(['page' => $page - 1])) ?>">&larr; Prev</a><?php endif; ?>
  <span>Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= e($self . qs(['page' => $page + 1])) ?>">Next &rarr;</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php adm_foot(); ?>
