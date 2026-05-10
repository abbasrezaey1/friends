<?php

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$n = !empty($_POST["n"]) ? (int)$_POST["n"] : 0;

if ($n <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Missing card number"
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT COALESCE(MIN(rank_order), 0) - 1 AS new_rank
        FROM `300friends`
    ");

    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $newRank = (int)$row["new_rank"];

    $stmt = $conn->prepare("
        UPDATE `300friends`
        SET rank_order = :rank_order,
            is_liked = 1
        WHERE n = :n
    ");

    $stmt->bindParam(":rank_order", $newRank, PDO::PARAM_INT);
    $stmt->bindParam(":n", $n, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode([
        "success" => true,
        "liked" => true,
        "rank_order" => $newRank
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}