<?php
require_once __DIR__ . '/_boot.php';
$cfg = [
  'title' => 'Users', 'singular' => 'user', 'table' => 'users', 'pk' => 'user_id',
  'from' => 'users u LEFT JOIN user_profiles up ON up.user_id = u.user_id',
  'cols' => 'u.*, up.phone, up.nid, up.address, (SELECT COUNT(*) FROM trips t WHERE t.user_id = u.user_id) AS trips, fn_user_total_spent(u.user_id) AS spent',
  'search' => ['u.name', 'u.email', 'up.nid', 'up.phone'],
  'filters' => ['role' => ['label' => 'Role', 'col' => 'u.role', 'options' => ['ADMIN', 'CUSTOMER']]],
  'sorts' => ['name' => 'u.name', 'joined' => 'u.created_at', 'trips' => 'trips', 'spent' => 'spent'], 'default_sort' => 'joined', 'default_dir' => 'DESC',
  'columns' => [['name', 'Name', 'text', 'name'], ['email', 'Email'], ['role', 'Role', 'pill'], ['nid', 'NID'], ['address', 'Address'], ['trips', 'Trips', 'text', 'trips'], ['spent', 'Spent', 'money', 'spent']],
  'fields' => [
    ['name' => 'name', 'label' => 'Full name', 'type' => 'text', 'required' => true, 'maxlen' => 100],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'maxlen' => 150],
    ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => ['CUSTOMER', 'ADMIN'], 'required' => true],
    ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'hint' => 'Leave empty when editing to keep the current password.'],
  ],
  'validate' => function ($v, $pdo, $editId) use ($me) {
    if ($editId === $me['id'] && ($v['role'] ?? '') !== 'ADMIN') return 'You cannot remove your own admin role.';
    return '';
  },
  'delete_guard' => fn($id) => $id === $me['id'] ? 'You cannot delete your own account.' : '',
];
include __DIR__ . '/_crud.php';
