<?php
session_start();
header('Content-Type: application/json');
include("db.php");

$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input["id"])) {
    echo json_encode(["success" => false, "message" => "Missing ID"]);
    exit;
}

$id = (int)$input["id"];
$currentUser = $_SESSION["username"];

// 1️⃣ Fetch current borrower
$stmt = $conn->prepare("SELECT borrowed_by, status FROM books WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    echo json_encode(["success" => false, "message" => "Book not found"]);
    exit;
}

if ($book["status"] === "Available") {
    echo json_encode(["success" => false, "message" => "Book is not borrowed"]);
    exit;
}

// 2️⃣ Verify user is the borrower
if ($book["borrowed_by"] !== $currentUser) {
    echo json_encode([
        "success" => false,
        "message" => "You cannot return this book. Only the borrower (".$book["borrowed_by"].") can return it."
    ]);
    exit;
}

// 3️⃣ Return the book
$stmt2 = $conn->prepare("
    UPDATE books 
    SET status='Available', returned_date=NOW(), borrowed_by=NULL 
    WHERE id=?
");
$stmt2->bind_param("i", $id);
$ok = $stmt2->execute();
$stmt2->close();

if (!$ok) {
    echo json_encode(["success" => false, "message" => "Return failed"]);
    exit;
}

echo json_encode(["success" => true]);
