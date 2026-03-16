<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'notice_board';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>