<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/card_image_helpers.php';

header('Content-Type: application/json; charset=UTF-8');

$n = !empty($_POST['n']) ? (int)$_POST['n'] : 0;

if ($n < 1) {
    echo json_encode(array(
        'success' => false,
        'error' => 'Missing card number'
    ));
    exit;
}

try {
    $stmt = $conn->prepare("
        DELETE FROM `300friends`
        WHERE n = :n
        LIMIT 1
    ");

    $stmt->bindParam(':n', $n, PDO::PARAM_INT);
    $stmt->execute();

    $mp3Path = __DIR__ . '/../audio/' . $n . '.mp3';
    $webmPath = __DIR__ . '/../audio/' . $n . '.webm';

    if (file_exists($mp3Path)) {
        unlink($mp3Path);
    }

    if (file_exists($webmPath)) {
        unlink($webmPath);
    }

    delete_card_images($n);

    echo json_encode(array(
        'success' => true
    ));
} catch (PDOException $e) {
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}

