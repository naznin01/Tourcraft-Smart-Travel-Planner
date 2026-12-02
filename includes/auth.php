<?php
// Session + database connection + small helper functions. Included by every page.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '৳' . number_format((float)$n); }
function slug($s) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(str_replace("'", '', $s))), '-'); }

function current_user() { return $_SESSION['user'] ?? null; }

function login_user($row) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$row['user_id'], 'name' => $row['name'], 'role' => $row['role']];
}
function require_login() {
    if (!current_user()) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI']; header('Location: login.php'); exit; }
}
function require_role($role) {
    require_login();
    if (current_user()['role'] !== $role) { http_response_code(403); die('Access denied'); }
}
// Old sample users have plain-text passwords, new signups are stored hashed. Both work.
function check_password($input, $stored) {
    if (preg_match('/^\$2[ayb]\$/', $stored)) return password_verify($input, $stored);
    return hash_equals($stored, $input);
}
function go_after_login() {
    $to = $_SESSION['after_login'] ?? ((current_user()['role'] ?? '') === 'ADMIN' ? 'admin/index.php' : 'index.php');
    unset($_SESSION['after_login']);
    header('Location: ' . $to); exit;
}