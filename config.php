<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "esuite1";

$conn = new mysqli($host, $user, $pass, $dbname, 3307);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
?>