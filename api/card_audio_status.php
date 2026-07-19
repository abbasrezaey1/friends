<?php

require_once __DIR__ . '/card_image_helpers.php';

header('Content-Type: application/json; charset=UTF-8');

$n = !empty($_POST['n']) ? (int)$_POST['n'] : 0;

if ($n < 1) {
    echo json_encode(array(
        'hasAudio' => false,
        'hasImage' => false,
        'imageUrl' => null
    ));
    exit;
}

$mp3Path = __DIR__ . '/../audio/' . $n . '.mp3';
$webmPath = __DIR__ . '/../audio/' . $n . '.webm';
$imageUrl = find_card_image_url($n);

echo json_encode(array(
    'hasAudio' => file_exists($mp3Path) || file_exists($webmPath),
    'hasImage' => $imageUrl !== null,
    'imageUrl' => $imageUrl
));
