<?php
require_once 'includes/auth.php';
require_once 'includes/profile.php';
require_login();
$me = current_user(); $uid = $me['id'];
$title = 'My Profile | TourCraft';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$st = $pdo->prepare("SELECT name, email, password FROM users WHERE user_id = ?");
$st->execute([$uid]);
$u = $st->fetch();
$prof = get_profile($pdo, $uid);
$errors = []; $saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid request.'); }
    $name = trim($_POST['name'] ?? '');
    $phone = preg_replace('/[\s-]+/', '', $_POST['phone'] ?? '');
    $nid = preg_replace('/[\s-]+/', '', $_POST['nid'] ?? '');
    $addr = trim($_POST['address'] ?? '');
    $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? '';
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Please enter your name.';
    if ($phone !== '' && !preg_match('/^\+?\d{10,15}$/', $phone)) $errors[] = 'Please enter a valid phone number.';
    if ($nid !== '' && !preg_match('/^(\d{10}|\d{13}|\d{17})$/', $nid)) $errors[] = 'NID must be 10, 13 or 17 digits.';
    if (mb_strlen($addr) > 255) $errors[] = 'Address is too long.';
    if ($new !== '') {
        if (!check_password($cur, $u['password'])) $errors[] = 'Your current password is not correct.';
        elseif (strlen($new) < 6) $errors[] = 'The new password must be at least 6 characters.';
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET name = ? WHERE user_id = ?")->execute([$name, $uid]);
            if ($new !== '') $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            $pdo->prepare("INSERT IGNORE INTO user_profiles (user_id) VALUES (?)")->execute([$uid]);
            $pdo->prepare("UPDATE user_profiles SET phone = ?, nid = ?, address = ? WHERE user_id = ?")
                ->execute([$phone ?: null, $nid ?: null, $addr ?: null, $uid]);
            $pdo->commit();
            $_SESSION['user']['name'] = $name; $saved = true;
            $u['name'] = $name; $prof = get_profile($pdo, $uid);
        } catch (PDOException $ex) { $pdo->rollBack(); $errors[] = 'Could not save. Please try again.'; }
    } else { $prof = ['phone' => $phone, 'nid' => $nid, 'address' => $addr]; $u['name'] = $name; }
}
include 'includes/header.php';
?>
<style>
.pf{max-width:760px;margin:0 auto;padding:56px 24px 80px;width:100%;flex:1}
.pf h1{font-family:var(--head);font-size:clamp(2rem,5vw,2.8rem);margin-bottom:6px}
.pf-card{margin-top:24px;padding:26px;border-radius:22px;background:#0a2f3bcc;border:1px solid #eaf6f424}
.pf-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}.pf-wide{grid-column:1/-1}
.pf label{display:block;font-size:.85rem;color:var(--muted);margin-bottom:6px}
.pf input,.pf textarea{width:100%;padding:12px 14px;border-radius:14px;border:1px solid #eaf6f42e;background:#ffffff0f;color:var(--foam);font:inherit}
.pf input:focus,.pf textarea:focus{outline:none;border-color:var(--teal);box-shadow:0 0 0 3px #18b5a640}
.pf input[readonly]{opacity:.65}
.pf h2{font-family:var(--head);font-size:1.15rem;color:var(--sand);margin:26px 0 12px}
.pf small{color:var(--muted)}
.pf-ok{padding:11px 18px;border-radius:12px;background:#18b5a626;border:1px solid #18b5a680;margin-top:16px}
.pf-err{padding:11px 18px;border-radius:12px;background:#e5484d26;border:1px solid #e5484d99;margin-top:16px}
.pf-btn{margin-top:22px;padding:13px 30px;border:0;border-radius:14px;background:var(--teal);color:#04202a;font:700 1rem var(--body);cursor:pointer;transition:background .2s}.pf-btn:hover{background:var(--sand)}
@media (max-width:560px){.pf-grid{grid-template-columns:1fr}}
</style>
<main class="pf">
  <h1>My Profile</h1>
  <p class="muted" style="color:var(--muted)">Your details are saved once, so we never ask for them again when you book.</p>
  <?php if ($saved): ?><p class="pf-ok" role="status">Your profile is saved.</p><?php endif; ?>
  <?php if ($errors): ?><div class="pf-err" role="alert"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>

  <form class="pf-card" method="post" action="profile.php">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <div class="pf-grid">
      <div><label for="pn">Full name</label><input id="pn" name="name" value="<?= e($u['name']) ?>" required maxlength="100"></div>
      <div><label for="pe">Email</label><input id="pe" value="<?= e($u['email']) ?>" readonly></div>
      <div><label for="pp">Phone</label><input id="pp" name="phone" type="tel" value="<?= e($prof['phone']) ?>" placeholder="01XXXXXXXXX"></div>
      <div><label for="pi">NID number</label><input id="pi" name="nid" inputmode="numeric" value="<?= e($prof['nid']) ?>" placeholder="10, 13 or 17 digits"></div>
      <div class="pf-wide"><label for="pa">Address</label><textarea id="pa" name="address" rows="3" placeholder="House, road, area, city"><?= e($prof['address']) ?></textarea></div>
    </div>
    <h2>Change password</h2>
    <div class="pf-grid">
      <div><label for="pc">Current password</label><input id="pc" name="current_password" type="password" autocomplete="current-password"></div>
      <div><label for="pw">New password</label><input id="pw" name="new_password" type="password" autocomplete="new-password" placeholder="At least 6 characters"></div>
    </div>
    <small>Leave the password fields empty to keep your current password.</small><br>
    <button class="pf-btn" type="submit">Save changes</button>
  </form>
</main>
<?php include 'includes/footer.php'; ?>
