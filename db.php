<?php
// db.php
$host = 'sql100.infinityfree.com';
$user = 'if0_40593333';
$pass = 'NdjuU2DW2GFUJZ';
$db   = 'if0_40593333_bookonlineborrow';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("DB connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
