<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/card_image_helpers.php';

$n = !empty($_POST['n']) ? (int)$_POST['n'] : 0;
$name = !empty($_POST['name']) ? trim($_POST['name']) : '';
$meaning = !empty($_POST['meaning']) ? trim($_POST['meaning']) : '';
$deleteVoice = !empty($_POST['deleteVoice']) ? (int)$_POST['deleteVoice'] : 0;
$audioData = !empty($_POST['audioData']) ? $_POST['audioData'] : '';
$deleteImage = !empty($_POST['deleteImage']) ? (int)$_POST['deleteImage'] : 0;
$imageData = isset($_POST['imageData']) ? $_POST['imageData'] : '';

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

    if ($deleteImage === 1) {
        delete_card_images($n);
    }

    $imageSaved = null;
    $imageError = null;

    if (is_string($imageData) && strpos($imageData, 'data:image/') === 0) {
        $imageSaved = save_card_image_data($n, $imageData);
        if (!$imageSaved) {
            $imageError = 'Image could not be saved (check img/cards permissions or format).';
        }
    }

    echo json_encode(array(
        'success' => true,
        'imageUrl' => find_card_image_url($n),
        'imageSaved' => $imageSaved,
        'imageError' => $imageError
    ));

} catch(PDOException $e) {
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}