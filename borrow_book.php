<?php
session_start();
header('Content-Type: application/json');
include("db.php");

$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input["id"])) {
    echo json_encode(["success" => false, "message" => "Missing book ID"]);
    exit;
}

$id = (int)$input["id"];
$user = $_SESSION["username"];

// 1️⃣ Check if already borrowed
$check = $conn->prepare("SELECT status FROM books WHERE id=?");
$check->bind_param("i", $id);
$check->execute();
$data = $check->get_result()->fetch_assoc();
$check->close();

if ($data["status"] === "Borrowed") {
    echo json_encode(["success" => false, "message" => "Book already borrowed"]);
    exit;
}

// 2️⃣ Borrow the book
$stmt = $conn->prepare("
    UPDATE books 
    SET status='Borrowed', borrowed_by=?, borrowed_date=NOW(), returned_date=NULL 
    WHERE id=?
");
$stmt->bind_param("si", $user, $id);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    echo json_encode(["success" => false, "message" => "Failed to borrow"]);
    exit;
}

echo json_encode(["success" => true]);
