<?php

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$n_previous = !empty($_POST["n_previous"])
    ? (int)$_POST["n_previous"]
    : 0;

try {

    if ($n_previous === 0) {

        $stmt = $conn->prepare("
            SELECT n, name, meaning, is_liked
            FROM `300friends`
            ORDER BY rank_order DESC, n DESC
            LIMIT 1
        ");

        $stmt->execute();

    } else {

        $stmt = $conn->prepare("
            SELECT rank_order
            FROM `300friends`
            WHERE n = :n
            LIMIT 1
        ");

        $stmt->bindParam(':n', $n_previous, PDO::PARAM_INT);
        $stmt->execute();

        $current = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$current) {

            $stmt = $conn->prepare("
                SELECT n, name, meaning, is_liked
                FROM `300friends`
                ORDER BY rank_order DESC, n DESC
                LIMIT 1
            ");

            $stmt->execute();

        } else {

            $currentRank = (int)$current['rank_order'];

            $stmt = $conn->prepare("
                SELECT n, name, meaning, is_liked
                FROM `300friends`
                WHERE
                    rank_order < :rank_order
                    OR (
                        rank_order = :rank_order
                        AND n < :n
                    )
                ORDER BY rank_order DESC, n DESC
                LIMIT 1
            ");

            $stmt->bindParam(':rank_order', $currentRank, PDO::PARAM_INT);
            $stmt->bindParam(':n', $n_previous, PDO::PARAM_INT);

            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {

                $stmt = $conn->prepare("
                    SELECT n, name, meaning, is_liked
                    FROM `300friends`
                    ORDER BY rank_order DESC, n DESC
                    LIMIT 1
                ");

                $stmt->execute();

            } else {

                echo json_encode(array(
                    $row['n'],
                    $row['name'],
                    $row['meaning'],
                    $row['n'],
                    (int)$row['is_liked']
                ));

                exit;
            }
        }
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(array(
        $row['n'],
        $row['name'],
        $row['meaning'],
        $row['n'],
        (int)$row['is_liked']
    ));

} catch(PDOException $e) {

    echo json_encode(array(
        0,
        "Database error",
        $e->getMessage(),
        0,
        0
    ));
}