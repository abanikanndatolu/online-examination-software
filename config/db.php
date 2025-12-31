<?php
$host = 'localhost';
$db = 'online_exam';
$user = 'examiner';
$pass = 'examiner123';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
