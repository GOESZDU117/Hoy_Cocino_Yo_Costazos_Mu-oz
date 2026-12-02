<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "munoz_costazos_db";

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Enciende MySQL en XAMPP."]));
}

$conn->query("CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8 COLLATE utf8_general_ci");
$conn->select_db($db);
$conn->set_charset("utf8");

$check = $conn->query("SHOW TABLES LIKE 'CLIENTE'");
if ($check->num_rows == 0) {
    $sqlSchema = file_get_contents(__DIR__ . "/basededatos.sql");
    $conn->multi_query($sqlSchema);
    while ($conn->next_result()) {;} 
}
?>