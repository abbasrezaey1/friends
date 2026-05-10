<?php

$servername = "localhost";
$dbname = "your_database";
$username = "your_user";
$password = "your_password";

try {

    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch(PDOException $e) {

    die("Database Error: " . $e->getMessage());

}
