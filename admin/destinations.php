<?php
require_once __DIR__ . '/_boot.php';
$cfg = [
  'title' => 'Destinations', 'singular' => 'destination', 'table' => 'destinations', 'pk' => 'destination_id',
  'from' => 'destinations d',
  'cols' => 'd.*, (SELECT COUNT(*) FROM hotels h WHERE h.destination_id = d.destination_id) AS hotels,
             (SELECT COUNT(*) FROM activities a WHERE a.destination_id = d.destination_id) AS activities',
  'search' => ['d.destination_name', 'd.description'],
  'sorts' => ['name' => 'd.destination_name', 'hotels' => 'hotels', 'activities' => 'activities'], 'default_sort' => 'name',
  'columns' => [['destination_name', 'Destination', 'text', 'name'], ['description', 'Description'], ['hotels', 'Hotels', 'text', 'hotels'], ['activities', 'Activities', 'text', 'activities']],
  'fields' => [
    ['name' => 'destination_name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'maxlen' => 100],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'wide' => true],
  ],
];
include __DIR__ . '/_crud.php';
