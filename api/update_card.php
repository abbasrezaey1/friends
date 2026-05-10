<?php

require_once __DIR__ . '/../config/db.php';

$n = !empty($_POST['n']) ? (int)$_POST['n'] : 0;
$name = !empty($_POST['name']) ? trim($_POST['name']) : '';
$meaning = !empty($_POST['meaning']) ? trim($_POST['meaning']) : '';
$deleteVoice = !empty($_POST['deleteVoice']) ? (int)$_POST['deleteVoice'] : 0;
$audioData = !empty($_POST['audioData']) ? $_POST['audioData'] : '';

if ($n < 1 || $name === '' || $meaning === '') {
    echo json_encode(array(
        'success' => false,
        'error' => 'Missing data'
    ));
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE `300friends`
        SET name = :name, meaning = :meaning
        WHERE n = :n
    ");

    $stmt->bindParam(':name', $name, PDO::PARAM_STR);
    $stmt->bindParam(':meaning', $meaning, PDO::PARAM_STR);
    $stmt->bindParam(':n', $n, PDO::PARAM_INT);

    $stmt->execute();

    $mp3Path = __DIR__ . '/../audio/' . $n . '.mp3';
    $webmPath = __DIR__ . '/../audio/' . $n . '.webm';

    if ($deleteVoice === 1) {
        if (file_exists($mp3Path)) {
            unlink($mp3Path);
        }

        if (file_exists($webmPath)) {
            unlink($webmPath);
        }
    }

    if (strpos($audioData, 'data:audio') === 0) {
        if (file_exists($mp3Path)) {
            unlink($mp3Path);
        }

        if (file_exists($webmPath)) {
            unlink($webmPath);
        }

        $parts = explode(',', $audioData);

        if (count($parts) === 2) {
            file_put_contents($webmPath, base64_decode($parts[1]));
        }
    }

    echo json_encode(array(
        'success' => true
    ));

} catch(PDOException $e) {
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}