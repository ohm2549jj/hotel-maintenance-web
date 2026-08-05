<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "hotel_maintenance";

$conn = new mysqli($host, $user, $pass, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die(json_encode(["error" => "Database Connection Failed: " . $conn->connect_error]));
}
?>