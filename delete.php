<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include("db.php");

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Check if the ID exists before deleting
    $stmt = $conn->prepare("SELECT id FROM books WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Delete the book
        $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        // Find the lowest missing ID
        $result = $conn->query("SELECT MIN(t1.id + 1) AS next_id FROM books t1 LEFT JOIN books t2 ON t1.id + 1 = t2.id WHERE t2.id IS NULL");
        $row = $result->fetch_assoc();
        $next_id = $row['next_id'];

        // Reset AUTO_INCREMENT to the missing ID
        if ($next_id) {
            $conn->query("ALTER TABLE books AUTO_INCREMENT = $next_id");
        }

        header("Location: dashboard.php");
        exit();
    } else {
        echo "<script>alert('Record not found'); window.location.href='dashboard.php';</script>";
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>
