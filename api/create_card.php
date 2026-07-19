<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/card_image_helpers.php';

$n = !empty($_POST["n"]) ? (int)$_POST["n"] : 1;
$name = !empty($_POST["name"]) ? trim($_POST["name"]) : "";
$meaning = !empty($_POST["meaning"]) ? trim($_POST["meaning"]) : "";
$audioData = !empty($_POST["audioData"]) ? $_POST["audioData"] : "";
$imageData = isset($_POST['imageData']) ? $_POST['imageData'] : '';
$wantJson = !empty($_POST["json"]) && $_POST["json"] === "1";

if ($wantJson) {
    header('Content-Type: application/json; charset=UTF-8');
} else {
    header('Content-Type: text/html; charset=UTF-8');
}

if ($name === "" || $meaning === "" || $audioData === "") {
    if ($wantJson) {
        echo json_encode(array(
            'success' => false,
            'error' => 'Missing data'
        ));
        exit;
    }

    die("Missing data");
}

try {
    /* Put new cards on top by using the smallest rank_order - 1 */
    $stmt = $conn->prepare("
        SELECT COALESCE(MIN(rank_order), 0) - 1 AS new_rank
        FROM `300friends`
    ");
    $stmt->execute();
    $rankRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $newRank = (int)$rankRow['new_rank'];

    $stmt = $conn->prepare("
        INSERT INTO `300friends` (`n`, `name`, `meaning`, `rank_order`, `is_liked`)
        VALUES (:n, :name, :meaning, :rank_order, 0)
    ");

    $stmt->bindParam(':n', $n, PDO::PARAM_INT);
    $stmt->bindParam(':name', $name, PDO::PARAM_STR);
    $stmt->bindParam(':meaning', $meaning, PDO::PARAM_STR);
    $stmt->bindParam(':rank_order', $newRank, PDO::PARAM_INT);

    $stmt->execute();

    if (strpos($audioData, 'data:audio') === 0) {
        $audioParts = explode(',', $audioData);

        if (count($audioParts) === 2) {
            $decodedAudio = base64_decode($audioParts[1]);

            $audioPath = __DIR__ . '/../audio/' . $n . '.webm';

            file_put_contents($audioPath, $decodedAudio);
        }
    }

    $imageSaved = null;
    $imageError = null;

    if (is_string($imageData) && strpos($imageData, 'data:image/') === 0) {
        $imageSaved = save_card_image_data($n, $imageData);
        if (!$imageSaved) {
            $imageError = 'Image could not be saved (check img/cards permissions or format).';
        }
    }

    if ($wantJson) {
        echo json_encode(array(
            'success' => true,
            'n' => $n,
            'imageUrl' => find_card_image_url($n),
            'imageSaved' => $imageSaved,
            'imageError' => $imageError
        ));
        exit;
    }

} catch(PDOException $e) {
    if ($wantJson) {
        echo json_encode(array(
            'success' => false,
            'error' => $e->getMessage()
        ));
        exit;
    }

    die("Error: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <style>
        @font-face {
            font-family: "myfont";
            src: url("../css/myfont.ttf");
        }

        body {
            background-color: #9932CC;
            font-family: "myfont";
            color: white;
        }

        .container {
            font-size: 40px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
        }

        a {
            color: white;
        }
    </style>
</head>

<body>

<div class="container">

    <p><?php echo $n . ' - ' . htmlspecialchars($name); ?></p>

    <p><?php echo htmlspecialchars($meaning); ?></p>

    <audio controls>
        <source src="../audio/<?php echo $n; ?>.webm" type="audio/webm">
    </audio>

    <p style="font-size:50px;">
        Added!
        <a style="font-size:30px;" href="../pages/index.php">+ Add New</a>
    </p>

    <a style="font-size:50px;" href="../pages/index.php">
        Continue Learning &#8620;
    </a>

</div>

</body>
</html>