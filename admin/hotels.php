<?php
require_once __DIR__ . '/_boot.php';
$dests = "SELECT destination_id v, destination_name l FROM destinations ORDER BY destination_name";
$cfg = [
  'title' => 'Hotels', 'singular' => 'hotel', 'table' => 'hotels', 'pk' => 'hotel_id',
  'from' => 'hotels h JOIN destinations d ON d.destination_id = h.destination_id',
  'cols' => 'h.*, d.destination_name',
  'search' => ['h.hotel_name', 'd.destination_name'],
  'filters' => ['destination' => ['label' => 'Destination', 'col' => 'h.destination_id', 'ref' => $dests]],
  'sorts' => ['name' => 'h.hotel_name', 'dest' => 'd.destination_name', 'rating' => 'h.rating', 'price' => 'h.price_per_night'], 'default_sort' => 'dest',
  'columns' => [['hotel_name', 'Hotel', 'text', 'name'], ['destination_name', 'Destination', 'text', 'dest'], ['rating', 'Rating', 'text', 'rating'], ['price_per_night', 'Price / night', 'money', 'price']],
  'fields' => [
    ['name' => 'destination_id', 'label' => 'Destination', 'type' => 'select', 'ref' => $dests, 'required' => true],
    ['name' => 'hotel_name', 'label' => 'Hotel name', 'type' => 'text', 'required' => true, 'maxlen' => 150],
    ['name' => 'rating', 'label' => 'Rating (0 to 5)', 'type' => 'number', 'min' => 0, 'max' => 5, 'step' => '0.1'],
    ['name' => 'price_per_night', 'label' => 'Price per night (৳)', 'type' => 'number', 'min' => 0, 'step' => '1', 'required' => true],
  ],
];
include __DIR__ . '/_crud.php';
