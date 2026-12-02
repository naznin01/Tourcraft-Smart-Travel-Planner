<?php
require_once __DIR__ . '/_boot.php';
$cfg = [
  'title' => 'Discounts', 'singular' => 'package', 'table' => 'packages', 'pk' => 'package_id',
  'can_add' => false, 'can_delete' => false,
  'from' => 'packages p JOIN destinations d ON d.destination_id = p.destination_id',
  'cols' => 'p.*, d.destination_name',
  'search' => ['p.package_name', 'p.discount_name', 'd.destination_name'],
  'filters' => ['active' => ['label' => 'Status', 'col' => 'p.discount_active', 'options' => ['1', '0']]],
  'sorts' => ['name' => 'p.package_name', 'pct' => 'p.discount_percent', 'start' => 'p.discount_start_date', 'end' => 'p.discount_end_date'], 'default_sort' => 'name',
  'columns' => [['package_name', 'Package', 'text', 'name'], ['discount_name', 'Offer'], ['discount_percent', 'Discount', 'percent', 'pct'], ['discount_start_date', 'From', 'date', 'start'], ['discount_end_date', 'To', 'date', 'end'], ['discount_active', 'Status', 'bool']],
  'fields' => [
    ['name' => 'discount_name', 'label' => 'Offer name', 'type' => 'text', 'maxlen' => 100],
    ['name' => 'discount_percent', 'label' => 'Discount (%)', 'type' => 'number', 'min' => 0, 'max' => 100, 'step' => '0.5'],
    ['name' => 'discount_start_date', 'label' => 'Offer starts', 'type' => 'date', 'hint' => 'Applies to trips that start on or after this date.'],
    ['name' => 'discount_end_date', 'label' => 'Offer ends', 'type' => 'date'],
    ['name' => 'discount_active', 'label' => 'Status', 'type' => 'checkbox', 'hint' => 'Offer is active'],
  ],
  'validate' => function ($v) {
    if (!empty($v['discount_active'])) {
        if (empty($v['discount_percent']) || $v['discount_percent'] <= 0) return 'An active offer needs a discount above 0%.';
        if (empty($v['discount_start_date']) || empty($v['discount_end_date'])) return 'An active offer needs a start and an end date.';
    }
    if (!empty($v['discount_start_date']) && !empty($v['discount_end_date']) && $v['discount_start_date'] > $v['discount_end_date']) return 'The end date must be after the start date.';
    return '';
  },
];
include __DIR__ . '/_crud.php';
