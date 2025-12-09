<?php
include("db.php");

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();

// 26 Categories
$categories = [
    "Historical", "Horror", "Literary fiction", "Mystery", "Romance novel",
    "Fantasy", "Adventure fiction", "Graphic novel", "Science fiction", "Biography",
    "Crime", "Thriller", "Young adult", "Comedy", "Contemporary literature",
    "Dystopian", "Fairy tale", "Magical Realism", "Memoir", "Art", "Politics",
    "Romantic Suspense", "Children's fiction", "Satire"
];
?>
<!DOCTYPE html>
<html>
<head>
<title>Edit Book</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white p-5">

<div class="container">
<h2>Edit Book</h2>

<form action="update_book.php" method="POST" class="bg-secondary p-4 rounded">

    <input type="hidden" name="id" value="<?= htmlspecialchars($book['id']) ?>">

    <div class="mb-3">
        <label class="form-label">Title</label>
        <input class="form-control" name="title" value="<?= htmlspecialchars($book['title']) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Author</label>
        <input class="form-control" name="author" value="<?= htmlspecialchars($book['author']) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Year</label>
        <input type="number" class="form-control" name="year" value="<?= htmlspecialchars($book['year']) ?>">
    </div>

    <!-- FIXED: CATEGORY DROPDOWN -->
    <div class="mb-3">
        <label class="form-label">Category</label>
        <select class="form-control" name="category">
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat ?>" <?= ($book['category'] === $cat ? 'selected' : '') ?>>
                    <?= $cat ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button class="btn btn-primary">Save</button>
    <a href="categories.php" class="btn btn-light">Cancel</a>

</form>

</div>

</body>
</html>
