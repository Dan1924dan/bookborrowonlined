<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include("db.php");

// Get book details
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM books WHERE id=$id");
$book = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $year = $_POST['year'];

    $stmt = $conn->prepare("UPDATE books SET title=?, author=?, year=? WHERE id=?");
    $stmt->bind_param("ssii", $title, $author, $year, $id);

    if ($stmt->execute()) {
        header("Location: dashboard.php");
        exit();
    } else {
        echo "<script>alert('Error updating book');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book</title>
    <link rel="stylesheet" href="css/edit.css">
</head>
<body>
    <div class="form-container">
        <h2>Edit Book</h2>
        <form method="POST">
            <input type="text" name="title" value="<?php echo $book['title']; ?>" required>
            <input type="text" name="author" value="<?php echo $book['author']; ?>" required>
            <input type="number" name="year" value="<?php echo $book['year']; ?>" required>
            <button type="submit">Update Book</button>
        </form>
        <a href="dashboard.php">Cancel</a>
    </div>
</body>
</html>
