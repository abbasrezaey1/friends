<?php

/**
 * Card image helpers — files live in /img/cards/{n}.{ext}
 */

function card_image_dir() {
    return __DIR__ . '/../img/cards';
}

function card_image_extensions() {
    return array('jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif', 'heic', 'heif');
}

function find_card_image_path($n) {
    $n = (int)$n;
    if ($n < 1) {
        return null;
    }

    $dir = card_image_dir();

    foreach (card_image_extensions() as $ext) {
        $path = $dir . '/' . $n . '.' . $ext;
        if (file_exists($path)) {
            return $path;
        }
    }

    return null;
}

function find_card_image_url($n) {
    $path = find_card_image_path($n);
    if (!$path) {
        return null;
    }

    $ext = pathinfo($path, PATHINFO_EXTENSION);
    return '/img/cards/' . (int)$n . '.' . $ext;
}

/**
 * JSON payload for get_next / get_previous card APIs.
 * Index 5 is imageUrl (string) or null.
 */
function card_api_payload($row) {
    return array(
        $row['n'],
        $row['name'],
        $row['meaning'],
        $row['n'],
        (int)$row['is_liked'],
        find_card_image_url($row['n'])
    );
}

function delete_card_images($n) {
    $n = (int)$n;
    if ($n < 1) {
        return;
    }

    $dir = card_image_dir();

    foreach (card_image_extensions() as $ext) {
        $path = $dir . '/' . $n . '.' . $ext;
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}

function card_image_ext_from_mime($mime) {
    $mime = strtolower(trim($mime));
    $mime = str_replace('image/', '', $mime);

    // strip "+xml" etc
    if (strpos($mime, '+') !== false) {
        $mime = explode('+', $mime, 2)[0];
    }

    $map = array(
        'jpeg' => 'jpg',
        'jpg' => 'jpg',
        'pjpeg' => 'jpg',
        'png' => 'png',
        'x-png' => 'png',
        'webp' => 'webp',
        'gif' => 'gif',
        'bmp' => 'bmp',
        'x-ms-bmp' => 'bmp',
        'x-windows-bmp' => 'bmp',
        'avif' => 'avif',
        'heic' => 'heic',
        'heif' => 'heif',
        'svg' => 'svg',
        'svg+xml' => 'svg'
    );

    if (isset($map[$mime])) {
        return $map[$mime];
    }

    // Fallback: sanitize to alphanumeric extension
    $clean = preg_replace('/[^a-z0-9]/', '', $mime);
    return $clean !== '' ? $clean : 'jpg';
}

/**
 * Save a data:image/...;base64,... payload as img/cards/{n}.{ext}
 * Returns true on success.
 */
function save_card_image_data($n, $imageData) {
    $n = (int)$n;

    if ($n < 1 || !is_string($imageData) || $imageData === '') {
        return false;
    }

    // Accept any data:image/<type>[;params];base64,...
    if (!preg_match('#^data:image/([a-z0-9.+-]+)(?:;[^,]*)?;base64,#i', $imageData, $m)) {
        return false;
    }

    $ext = card_image_ext_from_mime($m[1]);

    $parts = explode(',', $imageData, 2);
    if (count($parts) !== 2) {
        return false;
    }

    $binary = base64_decode($parts[1], true);
    if ($binary === false || strlen($binary) < 24) {
        return false;
    }

    // Soft size cap ~8MB decoded
    if (strlen($binary) > 8 * 1024 * 1024) {
        return false;
    }

    $dir = card_image_dir();
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
    }

    if (!is_writable($dir)) {
        return false;
    }

    delete_card_images($n);

    $path = $dir . '/' . $n . '.' . $ext;
    return @file_put_contents($path, $binary) !== false;
}
