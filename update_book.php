<?php
include("db.php");

$id = $_POST["id"];
$title = $_POST["title"];
$author = $_POST["author"];
$year = $_POST["year"];
$category = $_POST["category"];

$stmt = $conn->prepare("UPDATE books SET title=?, author=?, year=?, category=? WHERE id=?");
$stmt->bind_param("ssisi", $title, $author, $year, $category, $id);
$stmt->execute();

echo "<script>alert('Book updated!'); window.location.href='categories.php';</script>";
?>
    