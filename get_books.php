<?php
include("db.php");

$category = $_GET["category"];

$stmt = $conn->prepare("SELECT * FROM books WHERE category=? ORDER BY id DESC");
$stmt->bind_param("s", $category);
$stmt->execute();
$result = $stmt->get_result();

$books = [];

while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

echo json_encode($books);
?>
