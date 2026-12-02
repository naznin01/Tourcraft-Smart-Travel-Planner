<?php
require_once __DIR__ . '/_boot.php';
$dests = "SELECT destination_id v, destination_name l FROM destinations ORDER BY destination_name";
$cfg = [
  'title' => 'Activities', 'singular' => 'activity', 'plural' => 'activities', 'table' => 'activities', 'pk' => 'activity_id',
  'from' => 'activities a JOIN destinations d ON d.destination_id = a.destination_id',
  'cols' => 'a.*, d.destination_name',
  'search' => ['a.activity_name', 'a.category', 'd.destination_name'],
  'filters' => ['destination' => ['label' => 'Destination', 'col' => 'a.destination_id', 'ref' => $dests]],
  'sorts' => ['name' => 'a.activity_name', 'dest' => 'd.destination_name', 'cat' => 'a.category', 'cost' => 'a.base_cost'], 'default_sort' => 'dest',
  'columns' => [['activity_name', 'Activity', 'text', 'name'], ['destination_name', 'Destination', 'text', 'dest'], ['category', 'Category', 'text', 'cat'], ['base_cost', 'Cost / person', 'money', 'cost']],
  'fields' => [
    ['name' => 'destination_id', 'label' => 'Destination', 'type' => 'select', 'ref' => $dests, 'required' => true],
    ['name' => 'activity_name', 'label' => 'Activity name', 'type' => 'text', 'required' => true, 'maxlen' => 150],
    ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'maxlen' => 80, 'suggest' => "SELECT DISTINCT category FROM activities WHERE category IS NOT NULL ORDER BY 1"],
    ['name' => 'base_cost', 'label' => 'Cost per person (৳)', 'type' => 'number', 'min' => 0, 'step' => '1', 'required' => true],
  ],
];
include __DIR__ . '/_crud.php';
