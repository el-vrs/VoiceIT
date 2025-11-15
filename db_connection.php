<?php
$servername = "localhost";
$username = "u967494580_Voiceit";
$password = "8d#Sfk@Ib";
$dbname = "u967494580_Voiceit";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
