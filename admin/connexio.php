<?php
/* Connexió a la base de dades */

$servername = "localhost";
$username = "root";
$password = "";
$database = "eip";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("No es pot connectar: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Utilitzar també el nom $cnx
$cnx = $conn;
?>