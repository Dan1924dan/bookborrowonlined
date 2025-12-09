<?php
// addbook.php - Add Book with image upload
session_start();
require_once "db.php"; // this file must set $conn as mysqli connection

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$genreTables = [
    "Historical"               => "historical",
    "Mystery"                  => "mystery",
    "Adventure fiction"        => "adventure_fiction",
    "Biography"                => "biography",
    "Young adult"              => "young_adult",
    "Dystopian"                => "dystopian",
    "Memoir"                   => "memoir",
    "Romantic Suspense"        => "romantic_suspense",
    "Horror"                   => "horror",
    "Romance novel"            => "romance_novel",
    "Graphic novel"            => "graphic_novel",
    "Crime"                    => "crime",
    "Comedy"                   => "comedy",
    "Fairy tale"               => "fairy_tale",
    "Art"                      => "art",
    "Children's fiction"       => "childrens_fiction",
    "Literary fiction"         => "literary_fiction",
    "Fantasy"                  => "fantasy",
    "Science fiction"          => "science_fiction",
    "Thriller"                 => "thriller",
    "Contemporary literature"  => "contemporary_literature",
    "Magical Realism"          => "magical_realism",
    "Politics"                 => "politics",
    "Satire"                   => "satire"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $year = intval($_POST['year'] ?? 0);
    $category = $_POST['category'] ?? '';
    $added_by = $_SESSION['username'];

    // Basic validation
    if ($title === '' || $author === '' || $year <= 0 || $category === '') {
        echo "<script>alert('Please fill all required fields'); location.href='addbook.php';</script>";
        exit();
    }

    if (!isset($genreTables[$category])) {
        echo "<script>alert('Invalid category'); location.href='addbook.php';</script>";
        exit();
    }

    $table = $genreTables[$category];

    // --- IMAGE UPLOAD HANDLING ---
    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'book_images' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            echo "<script>alert('Unable to create image directory'); location.href='addbook.php';</script>";
            exit();
        }
    }

    $bookImageName = null;

    if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['book_image'];

        // Validate upload success
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo "<script>alert('Image upload error.'); location.href='addbook.php';</script>";
            exit();
        }

        // Limit file size to 2MB
        $maxBytes = 2 * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            echo "<script>alert('Image too large. Max 2MB allowed.'); location.href='addbook.php';</script>";
            exit();
        }

        // Verify image (getimagesize) and allowed mime types
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            echo "<script>alert('Uploaded file is not a valid image.'); location.href='addbook.php';</script>";
            exit();
        }
        $mime = $imgInfo['mime'] ?? '';
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($mime, $allowed, true)) {
            echo "<script>alert('Unsupported image type. Use JPG, PNG, GIF or WEBP.'); location.href='addbook.php';</script>";
            exit();
        }

        // Sanitize original filename and produce a unique one
        $origName = basename($file['name']);
        $ext = pathinfo($origName, PATHINFO_EXTENSION);
        $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
        $bookImageName = time() . '_' . bin2hex(random_bytes(6)) . '.' . strtolower($ext);
        $targetPath = $uploadDir . $bookImageName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            echo "<script>alert('Failed to move uploaded file.'); location.href='addbook.php';</script>";
            exit();
        }

        // Optionally create a smaller thumbnail here if desired (not required)
    }

    // Generate RET-UUID (standard for your system)
    try {
        $uuid = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        $uuid = substr(md5(uniqid(mt_rand(), true)), 0, 32);
    }
    $qrText = "RET-" . $uuid;

    // Insert record including book_image (allow NULL)
    $sql = "INSERT INTO `$table` (title, author, year, added_by, status, qrcode, book_image) VALUES (?, ?, ?, ?, 'Available', ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        // rollback uploaded file if insert fails
        if ($bookImageName && file_exists($uploadDir . $bookImageName)) {
            @unlink($uploadDir . $bookImageName);
        }
        echo "<script>alert('Database error: failed to prepare statement'); location.href='addbook.php';</script>";
        exit();
    }

    // If bookImageName is null, bind as null (use 's' but pass null)
    $stmt->bind_param("ssisss", $title, $author, $year, $added_by, $qrText, $bookImageName);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        if ($bookImageName && file_exists($uploadDir . $bookImageName)) {
            @unlink($uploadDir . $bookImageName);
        }
        echo "<script>alert('Database error: insert failed'); location.href='addbook.php';</script>";
        exit();
    }

    echo "<script>
            window.location.href='categories.php?added=1';
        </script>";
        exit();

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Book | Book Borrower</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="css/addbook.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        .container-box { max-width:520px; margin:40px auto; font-family:'Poppins',sans-serif; }
        .container-box input, .container-box select { width:100%; padding:10px; margin-bottom:10px; border:1px solid #ccc; border-radius:6px; }
        .btn-add { background:#198754; color:#fff; padding:10px 14px; border:none; border-radius:6px; cursor:pointer; }
        .btn-logout { margin-top:10px; padding:8px 12px; }
        label { display:block; margin-bottom:6px; font-weight:600; }
        .preview { max-width:140px; max-height:160px; object-fit:cover; display:block; margin-bottom:10px; border-radius:6px; }
    </style>
</head>
<body>
    
    
<div class="jp-rain"></div>
<div class="container-box">
    <img src="image.png" alt="Logo" class="logo">

    <h2>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
    <h3>Add Book</h3>

    <form method="POST" enctype="multipart/form-data" novalidate>
        <input type="text" name="title" placeholder="Title" required>
        <input type="text" name="author" placeholder="Author" required>
        <input type="number" name="year" placeholder="Year" required min="1">

        <select name="category" required>
            <option value="" disabled selected>Select Category</option>
            <?php foreach (array_keys($genreTables) as $opt): ?>
                <option><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
        </select>


        <label for="book_image">Upload Book Picture (JPG / PNG / GIF / WEBP)</label>
        <input type="file" name="book_image" id="book_image" accept="image/*" required>

        <img id="previewImg" class="preview" style="display:none;" alt="Preview">

        <button type="submit" name="add" class="btn-add">ADD BOOK</button>
    </form>

    <a href="categories.php" class="dashboard-link">Go to Dashboard</a>
    <button class="btn-logout" onclick="confirmLogout()">Logout</button>
</div>


<script>
document.addEventListener("DOMContentLoaded", () => {

// Words to use in the rain
const words = ["OROZCO", "DIVINO", "PINAKA", "GWAPO"];

const container = document.querySelector(".jp-rain");
const screenWidth = window.innerWidth;

// Number of rain columns
const columnCount = Math.floor(screenWidth / 40);

for (let i = 0; i < columnCount; i++) {

    const col = document.createElement("div");
    col.classList.add("jp-column");

    let text = "";
    const length = 80; // number of vertical words per column

    for (let j = 0; j < length; j++) {
        const randomWord = words[Math.floor(Math.random() * words.length)];

        // Convert to vertical layout
        const verticalWord = randomWord.split("").join("<br>");

        text += verticalWord + "<br><br>";
    }

    col.innerHTML = text;

    // Column horizontal position
    col.style.left = `${i * 40}px`;

    // SLOW FALLING SPEED: 12s – 22s
    col.style.animationDuration = `${Math.random() * 10 + 50}s`;

    // Random delay
    col.style.animationDelay = `${Math.random() * 10}s`;

    container.appendChild(col);
}
});

</script>

<script>
document.getElementById('book_image').addEventListener('change', function(e){
    const f = this.files[0];
    const p = document.getElementById('previewImg');
    if (!f) { p.style.display = 'none'; return; }
    const reader = new FileReader();
    reader.onload = (ev) => {
        p.src = ev.target.result;
        p.style.display = 'block';
    };
    reader.readAsDataURL(f);
});

function confirmLogout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "index.html";
    }
}
</script>
</body>
</html>
