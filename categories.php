<?php
// categories.php - final (with Edit modal image upload + preview)
// NOTE: Assumes db.php sets $conn as mysqli connection
require_once "db.php";
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$currentUser = $_SESSION['username'];
date_default_timezone_set("Asia/Manila");
$conn->query("SET time_zone = '+08:00'");

/* -------------------------------------------------------------------
   CATEGORY -> TABLE map
------------------------------------------------------------------- */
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

function table_for_category($c) {
    global $genreTables;
    return $genreTables[$c] ?? null;
}

function reset_auto_increment_if_empty($table) {
    global $conn;
    if (!preg_match('/^[a-z0-9_]+$/i', $table)) return;
    $res = $conn->query("SELECT COUNT(*) FROM `$table`");
    $count = $res ? (int)$res->fetch_row()[0] : 0;
    if ($count === 0) {
        $conn->query("ALTER TABLE `$table` AUTO_INCREMENT = 1");
    }
}

/* -------------------------------------------------------------------
   AJAX: load books by category
------------------------------------------------------------------- */
if (isset($_GET['ajax']) && $_GET['ajax'] === "books_by_category") {
    header("Content-Type: application/json; charset=utf-8");
    $category = $_GET['category'] ?? '';
    $table = table_for_category($category);
    if (!$table) {
        echo json_encode(['success' => false, 'message' => 'Invalid category', 'books'=>[]]);
        exit();
    }
    $res = $conn->query("SELECT * FROM `$table` ORDER BY id ASC");
    $rows = [];
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = $r;
    echo json_encode(['success'=>true, 'books'=>$rows]);
    exit();
}

/* -------------------------------------------------------------------
   SEARCH (global live search)
------------------------------------------------------------------- */
if (isset($_POST['action']) && $_POST['action'] === 'search') {
    header("Content-Type: application/json; charset=utf-8");
    $query = trim($_POST['query'] ?? '');
    if ($query === '') {
        echo json_encode(['success'=>true, 'books'=>[]]);
        exit();
    }
    $like = '%' . strtolower($query) . '%';
    $results = [];
    foreach ($genreTables as $label => $table) {
        if (!preg_match('/^[a-z0-9_]+$/i', $table)) continue;
        $sql = "SELECT * FROM `$table` WHERE LOWER(title) LIKE ? OR LOWER(author) LIKE ? ORDER BY title ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) continue;
        $stmt->bind_param("ss", $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $row['category_label'] = $label;
            $results[] = $row;
        }
    }
    echo json_encode(['success'=>true, 'books'=>$results]);
    exit();
}

/* -------------------------------------------------------------------
   BORROW
------------------------------------------------------------------- */
if (isset($_POST['action']) && $_POST['action'] === 'borrow') {
    header("Content-Type: application/json; charset=utf-8");
    if (!isset($_SESSION['username'])) {
        echo json_encode(['success'=>false,'message'=>'Not authenticated']);
        exit();
    }
    $currentUser = $_SESSION['username'];
    $id = intval($_POST['book_id'] ?? 0);
    $category = $_POST['category'] ?? '';
    $table = table_for_category($category);
    if (!$table) { echo json_encode(['success'=>false,'message'=>'Invalid category']); exit(); }
    $stmt = $conn->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    if (!$book) { echo json_encode(['success'=>false,'message'=>'Book not found']); exit(); }
    $status = $book['status'] ?? 'Available';
    if (strtolower($status) === 'borrowed' || strtolower($status) === 'not available') {
        echo json_encode(['success'=>false,'message'=>'Book already borrowed']);
        exit();
    }
    try { $uuid = bin2hex(random_bytes(16)); } catch (Exception $e) { $uuid = substr(md5(uniqid(mt_rand(), true)),0,32); }
    $qr_text = 'RET-' . $uuid;
    $now = date("Y-m-d H:i:s");
    $stmt2 = $conn->prepare("UPDATE `$table` SET status='Borrowed', borrowed_by=?, borrowed_date=?, returned_date=NULL, qrcode=? WHERE id=?");
    $stmt2->bind_param("sssi", $currentUser, $now, $qr_text, $id);
    $ok = $stmt2->execute();
    if (!$ok) { echo json_encode(['success'=>false,'message'=>'Update failed']); exit(); }
    echo json_encode([
        'success'=>true,
        'message'=>'Borrowed successfully',
        'qrcode'=>$qr_text,
        'borrowed_date'=>date("M d, Y h:i A", strtotime($now)),
        'borrowed_by'=>$currentUser,
        'book_id'=>$id
    ]);
    exit();
}

/* -------------------------------------------------------------------
   RETURN via QR
------------------------------------------------------------------- */
if (isset($_POST['action']) && $_POST['action'] === 'return_via_qr') {
    header("Content-Type: application/json; charset=utf-8");
    if (!isset($_SESSION['username'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit(); }
    $currentUser = $_SESSION['username'];
    $qr_raw = trim($_POST['qr_data'] ?? '');
    if ($qr_raw === '') { echo json_encode(['success'=>false,'message'=>'Empty QR data']); exit(); }
    if (!preg_match('/^RET-[a-f0-9]{32}$/i',$qr_raw)) { echo json_encode(['success'=>false,'message'=>'Invalid QR format']); exit(); }
    foreach ($genreTables as $label => $table) {
        if (!preg_match('/^[a-z0-9_]+$/i', $table)) continue;
        $stmt = $conn->prepare("SELECT * FROM `$table` WHERE REPLACE(REPLACE(REPLACE(TRIM(qrcode),' ',''),'\\r',''),'\\n','') = ? LIMIT 1");
        if (!$stmt) continue;
        $stmt->bind_param("s", $qr_raw);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if (empty($row['borrowed_by']) || $row['borrowed_by'] !== $currentUser) {
                echo json_encode(['success'=>false,'message'=>'You did not borrow this book']); exit();
            }
            $now = date("Y-m-d H:i:s");
            $stmt2 = $conn->prepare("UPDATE `$table` SET status='Available', returned_date=?, borrowed_by=NULL, qrcode=NULL WHERE id=?");
            $stmt2->bind_param("si", $now, $row['id']);
            $ok2 = $stmt2->execute();
            if (!$ok2) { echo json_encode(['success'=>false,'message'=>'Update failed']); exit(); }
            echo json_encode(['success'=>true,'message'=>'Book returned successfully','book_id'=>$row['id'],'returned_date'=>date("M d, Y h:i A", strtotime($now))]);
            exit();
        }
    }
    echo json_encode(['success'=>false,'message'=>'QR not found']);
    exit();
}

/* -------------------------------------------------------------------
   EDIT (owner only) - supports image replacement (old file NOT deleted)
------------------------------------------------------------------- */
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    header("Content-Type: application/json; charset=utf-8");
    if (!isset($_SESSION['username'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit(); }
    $currentUser = $_SESSION['username'];
    $id = intval($_POST['book_id'] ?? 0);
    $category = $_POST['category'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $year = trim($_POST['year'] ?? '');
    if ($id<=0 || $title==='' || $author==='') { echo json_encode(['success'=>false,'message'=>'Invalid input']); exit(); }
    $table = table_for_category($category);
    if (!$table) { echo json_encode(['success'=>false,'message'=>'Invalid category']); exit(); }
    $stmt = $conn->prepare("SELECT added_by, book_image FROM `$table` WHERE id=? LIMIT 1");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$row = $res->fetch_assoc()) { echo json_encode(['success'=>false,'message'=>'Not found']); exit(); }
    if ($row['added_by'] !== $currentUser) { echo json_encode(['success'=>false,'message'=>'Only owner may edit']); exit(); }

    $oldImage = $row['book_image'];
    $newImageName = $oldImage; // default: keep existing

    // If a file was uploaded, validate and move it; do NOT delete old file
    if (!empty($_FILES['new_image']['name'])) {
        $file = $_FILES['new_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success'=>false,'message'=>'Image upload error']); exit();
        }
        $maxBytes = 2 * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            echo json_encode(['success'=>false,'message'=>'Image too large (max 2MB)']); exit();
        }
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) { echo json_encode(['success'=>false,'message'=>'Uploaded file is not a valid image']); exit(); }
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($imgInfo['mime'] ?? '', $allowed, true)) {
            echo json_encode(['success'=>false,'message'=>'Unsupported image type']); exit();
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $newImageName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $uploadDirFull = __DIR__ . '/book_images/';
        if (!is_dir($uploadDirFull)) @mkdir($uploadDirFull, 0755, true);
        $moved = move_uploaded_file($file['tmp_name'], $uploadDirFull . $newImageName);
        if (!$moved) {
            echo json_encode(['success'=>false,'message'=>'Failed to move uploaded image']); exit();
        }
        // Note: we DO NOT delete the old image file as per your instruction.
    }

    $stmt2 = $conn->prepare("UPDATE `$table` SET title=?, author=?, year=?, book_image=? WHERE id=?");
    $stmt2->bind_param("ssisi", $title, $author, $year, $newImageName, $id);
    $ok = $stmt2->execute();
    echo json_encode(['success'=> (bool)$ok, 'message'=> $ok ? 'Book updated' : 'Update failed']);
    exit();
}

/* -------------------------------------------------------------------
   DELETE (owner only)
   This version deletes DB record and also deletes the image file (if any).
   If you want to keep the file on disk even after deleting the DB row, change behavior.
------------------------------------------------------------------- */
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    header("Content-Type: application/json; charset=utf-8");
    if (!isset($_SESSION['username'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit(); }
    $currentUser = $_SESSION['username'];
    $id = intval($_POST['book_id'] ?? 0);
    $category = $_POST['category'] ?? '';
    $table = table_for_category($category);
    if (!$table) { echo json_encode(['success'=>false,'message'=>'Invalid category']); exit(); }
    $stmt = $conn->prepare("SELECT added_by, book_image FROM `$table` WHERE id=? LIMIT 1");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$row = $res->fetch_assoc()) { echo json_encode(['success'=>false,'message'=>'Not found']); exit(); }
    if ($row['added_by'] !== $currentUser) { echo json_encode(['success'=>false,'message'=>'Only owner may delete']); exit(); }

    $stmt2 = $conn->prepare("DELETE FROM `$table` WHERE id=? LIMIT 1");
    $stmt2->bind_param("i",$id);
    $ok = $stmt2->execute();

    // Delete image file if deletion succeeded and image exists
    if ($ok && !empty($row['book_image'])) {
        $f = __DIR__ . '/book_images/' . $row['book_image'];
        if (file_exists($f)) @unlink($f);
    }

    reset_auto_increment_if_empty($table);
    echo json_encode(['success'=> (bool)$ok, 'message'=> $ok ? 'Book deleted' : 'Delete failed']);
    exit();
}

/* -------------------------------------------------------------------
   Reset auto-increment of empty tables on page load (kept as requested)
------------------------------------------------------------------- */
foreach ($genreTables as $cat => $table) {
  $conn->query("SET @num := 0");
  $conn->query("UPDATE `$table` SET id = (@num := @num + 1) ORDER BY id");
  $conn->query("ALTER TABLE `$table` AUTO_INCREMENT = 1");
}

/* -------------------------------------------------------------------
   compute totals for UI
------------------------------------------------------------------- */
$categories = array_keys($genreTables);
$categoryCounts = [];
$totalBooksAll = 0;
foreach ($categories as $cat) {
    $table = table_for_category($cat);
    if (!preg_match('/^[a-z0-9_]+$/i', $table)) { $count = 0; }
    else {
        $res = $conn->query("SELECT COUNT(*) FROM `$table`");
        $count = $res ? (int)$res->fetch_row()[0] : 0;
    }
    $categoryCounts[$cat] = $count;
    $totalBooksAll += $count;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Book Categories</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="css/style2.css" rel="stylesheet">
<style>
#editModal .modal-dialog {
    max-width: 320px !important; /* Keeps modal small */
}

#editModal .modal-content {
    border-radius: 10px;
    padding: 10px;
}

.drop-area { border: 2px dashed #999; padding: 20px; border-radius: 10px; cursor: pointer; text-align:center; }
.drop-area.dragover { background: #e8f0ff; border-color:#0d6efd; }
.drop-preview { width:150px; display:none; }
.table-responsive { max-height:60vh; overflow:auto; }
.search-results { position:absolute; z-index:2000; background:#fff; width:100%; max-height:250px; overflow:auto; border:1px solid #ccc; border-radius:5px; }
.search-item:hover { background:#eef3ff; } 
.img-thumb { width:50px; height:60px; object-fit:cover; border-radius:4px; cursor:pointer; border:1px solid #ddd; }
.preview-full { max-width:100%; max-height:80vh; display:block; margin:auto; }
</style>
</head>
<body>



<div class="container py-3">
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center mb-3 gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="addbook.php" class="btn btn-secondary">⬅ Add Book</a>
            <div class="ms-2">Welcome, <strong><?= htmlspecialchars($currentUser) ?></strong></div>
        </div>
        <div class="ms-md-4 mt-2 mt-md-0" style="flex:1; max-width:560px; position:relative;">
            <div class="d-flex align-items-center">
                <input id="titleSearch" class="form-control me-2" placeholder="Search book title, author, or keywords..." autocomplete="off" style="position:relative; z-index:10;">
                <span id="totalBooks" class="badge bg-dark px-3 py-2" style="font-size:12px; white-space:nowrap;">Total Books: <?= (int)$totalBooksAll ?></span>
            </div>
            <div id="searchResults" class="search-results" style="display:none; position:absolute; top:42px; left:0; width:100%; background:white; border:1px solid #ddd; z-index:9999;"></div>
        </div>
        <div class="ms-auto mt-2 mt-md-0">
            <button id="logoutBtn" class="btn btn-danger">Logout</button>
        </div>
    </div>

<!-- CARD CONTAINER -->
<div id="cardsContainer" class="cards-wrapper mb-3">
    <?php foreach ($categories as $cat): ?>
    <div class="category-card d-inline-block p-3 me-2 mb-2" style="border:1px solid #e9e9e9; border-radius:8px; width:180px; vertical-align:top; cursor:pointer;" onclick="openBooks('<?= addslashes($cat) ?>')">
        <h6 style="font-weight:600; font-size:17px;"><?= htmlspecialchars($cat) ?></h6>
        <p class="text-white mb-3" style="font-size:14px; "><?= (int)$categoryCounts[$cat] ?> Books</p>
        <button class="btn btn-primary w-100" onclick="event.stopPropagation(); openBooks('<?= addslashes($cat) ?>')">View Books</button>
    </div>
    <?php endforeach; ?>
</div>

</div>

<!-- Books modal -->
<div class="modal fade" id="booksModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="modalTitle" class="modal-title"></h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row gy-3">
            <div class="col-lg-4">
                <h6>Return by QR Code</h6>
                <div id="dropArea" class="drop-area mt-2">
                    <div id="dropMessage">Drag & drop QR image here or click to choose</div>
                    <img id="dropPreview" class="drop-preview mt-2" alt="QR preview">
                    <input type="file" id="dropFile" accept="image/*" style="display:none;">
                </div>
                <div id="qrStatus" class="mt-2 fw-bold text-primary"></div>
            </div>

            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table table-striped table-hover text-center align-middle">
                        <thead class="table-dark position-sticky top-0">
                            <tr>
                                <th>ID</th>
                                <th>Book Picture</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Year</th>
                                <th>Status</th>
                                <th>Borrowed By</th>
                                <th>Borrowed</th>
                                <th>Returned</th>
                                <th>Added By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="booksTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Edit modal (SMALL + CENTERED + FIXED WIDTH) -->
<div class="modal fade" id="editModal">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 320px;"> 
    <form id="editForm" class="modal-content p-2" enctype="multipart/form-data" style="border-radius:10px;">
      
      <div class="modal-header py-2">
        <h5 class="modal-title">Edit Book</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <input type="hidden" id="edit_book_id">
        <input type="hidden" id="edit_category">

        <label>Title</label>
        <input id="edit_title" class="form-control form-control-sm mb-2" required>

        <label>Author</label>
        <input id="edit_author" class="form-control form-control-sm mb-2" required>

        <label>Year</label>
        <input id="edit_year" class="form-control form-control-sm mb-2" required>

        <label>Replace Book Picture (optional)</label>
        <input type="file" id="edit_image" name="new_image"
               class="form-control form-control-sm mb-2"
               accept="image/*">

        <img id="edit_image_preview"
             style="width:100px;height:120px;object-fit:cover;
                    border-radius:6px;display:none;border:1px solid #ccc;">
      </div>

      <div class="modal-footer py-2">
        <button type="submit" class="btn btn-primary btn-sm w-100">Save</button>
      </div>

    </form>
  </div>
</div>


<!-- Return success modal -->
<div class="modal fade" id="returnSuccessModal">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content p-3 text-center" style="border-radius:10px; max-width:260px; margin:auto;">
      <h5 class="text-success fw-bold">Returned</h5>
      <p style="font-size:13px;">Book has been successfully returned.</p>
    </div>
  </div>
</div>

<!-- Image full preview modal -->
<div class="modal fade" id="imagePreviewModal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3 text-center">
      <div class="modal-body">
        <img id="fullImageView" class="preview-full" alt="Full preview">
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/@zxing/library@latest"></script>
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
/* ------------------------------------------------------------------
   Cleaned & organized JS (kept your logic, slightly polished)
------------------------------------------------------------------ */

const currentUser = <?= json_encode($currentUser) ?>;
let currentCategory = "";
let booksData = [];
let searchTimeout = null;
let isSearchMode = false;

// Helpers
function escapeHtml(s){ if (s==null) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
function showAlert(msg){ alert(msg); }
function showSuccessPopup(msg){ /* lightweight: use browser alert for now */ alert(msg); }
function showErrorPopup(msg){ alert(msg); }

// QR image generator
function generateQrUrl(data, size = 500) {
    return "https://api.qrserver.com/v1/create-qr-code/?ecc=H&margin=10&size="
        + encodeURIComponent(size + "x" + size)
        + "&data=" + encodeURIComponent(data);
}

function normalizeQrToken(token) {
    if (!token) return '';
    let t = String(token || '').normalize('NFKC');
    t = t.replace(/[\uFEFF\x00-\x1F\x7F]/g, '');
    t = t.replace(/\s+/gu, '');
    return t;
}

function returnViaQr(qrText) {
    const token = normalizeQrToken(qrText);
    if (!/^RET-[A-Fa-f0-9]{32}$/.test(token)) {
        return Promise.resolve({success:false, message:'Invalid QR format'});
    }
    const f = new URLSearchParams();
    f.append('action','return_via_qr');
    f.append('qr_data', token);
    return fetch('', { method:'POST', body: f }).then(r => r.json());
}

/* ZXing */
const codeReader = new ZXing.BrowserQRCodeReader();

/* Build UI pieces */
function buildBorrowedUI(book) {
    const qrToken = (book.qrcode || '');
    const qrUrl = generateQrUrl(qrToken, 500);
    return `
        <div class="d-flex flex-column align-items-center">
            <img src="${qrUrl}" width="110" class="border mb-2" alt="QR">
            <button class="btn btn-sm btn-info w-100"
                onclick="downloadQRCode('${escapeHtml(qrToken)}', ${book.id}, '${escapeHtml(book.title || '')}')">
                Download QR
            </button>
        </div>
    `;
}

function buildActions(book, category) {
    const isOwner = (book.added_by === currentUser);
    const isBorrowed = (book.status && String(book.status).toLowerCase() === 'borrowed');
    const borrowedByCurrentUser = (book.borrowed_by === currentUser);

    if (borrowedByCurrentUser) return buildBorrowedUI(book);
    if (isBorrowed && !borrowedByCurrentUser) return `<span class="badge bg-secondary w-100 p-2">Borrowed</span>`;

    if (isOwner) {
        const editDeleteHtml = isSearchMode ? '' : `
            <button class="btn btn-sm btn-warning" onclick="openEdit(${book.id})">Edit</button>
            <button class="btn btn-sm btn-danger" onclick="deleteBookAjax(${book.id})">Delete</button>
        `;
        return `
            <div class="d-grid gap-1">
                <button class="btn btn-sm btn-success" onclick="borrowBookAjax(${book.id}, '${category.replace(/'/g,"\\'")}')">Borrow</button>
                ${editDeleteHtml}
            </div>
        `;
    }
    return `<button class="btn btn-sm btn-success w-100" onclick="borrowBookAjax(${book.id}, '${category.replace(/'/g,"\\'")}')">Borrow</button>`;
}

/* Render table */
function renderBooksTable(list, category) {
    booksData = list || [];
    currentCategory = category || currentCategory;
    const tbody = document.getElementById("booksTableBody");
    tbody.innerHTML = "";
    if (!booksData.length) {
        tbody.innerHTML = `<tr><td colspan="11" class="text-muted">No books found.</td></tr>`;
        return;
    }
    booksData.forEach(book => {
        const statusHtml = (book.status === "Available") ? "<span class='badge bg-success'>Available</span>" : "<span class='badge bg-danger'>Not Available</span>";
        const imgCell = book.book_image
            ? `<img src="book_images/${escapeHtml(book.book_image)}" class="img-thumb" alt="Cover" onclick="openImagePreview('${escapeHtml(book.book_image)}')">`
            : `<span class='text-muted'>No Image</span>`;
        tbody.insertAdjacentHTML("beforeend", `
            <tr>
                <td>${book.id}</td>
                <td>${imgCell}</td>
                <td>${escapeHtml(book.title)}</td>
                <td>${escapeHtml(book.author)}</td>
                <td>${escapeHtml(book.year)}</td>
                <td>${statusHtml}</td>
                <td>${escapeHtml(book.borrowed_by || "-")}</td>
                <td>${escapeHtml(book.borrowed_date || "-")}</td>
                <td>${escapeHtml(book.returned_date || "-")}</td>
                <td>${escapeHtml(book.added_by || "-")}</td>
                <td>${buildActions(book, category)}</td>
            </tr>
        `);
    });
}

/* Open image preview modal */
function openImagePreview(filename) {
    if (!filename) return;
    const img = document.getElementById('fullImageView');
    img.src = 'book_images/' + filename;
    const modal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
    modal.show();
}

/* Open books by category */
function openBooks(category) {
    isSearchMode = false;
    fetch(`?ajax=books_by_category&category=${encodeURIComponent(category)}`)
        .then(r => r.json())
        .then(resp => {
            if (!resp.success) return showAlert(resp.message || "Load failed");
            renderBooksTable(resp.books, category);
            document.getElementById("modalTitle").textContent = category + " Books";
            bootstrap.Modal.getOrCreateInstance(document.getElementById("booksModal")).show();
        })
        .catch(() => showAlert("Load failed"));
}

/* Borrow */
function borrowBookAjax(bookId, category) {
    const f = new URLSearchParams();
    f.append('action','borrow');
    f.append('book_id', bookId);
    f.append('category', category);
    fetch('', { method:'POST', body: f })
        .then(r=>r.json())
        .then(resp=>{
            if (!resp.success) return showAlert(resp.message || "Borrow failed");
            showSuccessPopup(resp.message || "Borrowed");
            if (!isSearchMode && currentCategory) {
                setTimeout(()=> openBooks(currentCategory), 200);
            } else {
                const idx = booksData.findIndex(b=>b.id == resp.book_id);
                if (idx !== -1) {
                    booksData[idx].status = 'Borrowed';
                    booksData[idx].borrowed_by = resp.borrowed_by;
                    booksData[idx].borrowed_date = resp.borrowed_date;
                    booksData[idx].qrcode = resp.qrcode;
                    renderBooksTable(booksData, currentCategory);
                } else {
                    if (currentCategory) openBooks(currentCategory);
                }
            }
        })
        .catch(()=> showErrorPopup("Borrow failed"));
}

/* Return (for displayed book) */
function returnBookViaUi(bookId) {
    const book = booksData.find(b => b.id == bookId);
    if (!book) return showAlert("Book not found");
    if (!book.qrcode) return showAlert("QR not available. Please upload/scan QR image.");
    const token = normalizeQrToken(book.qrcode);
    returnViaQr(token).then(resp=>{
        if (!resp.success) return showErrorPopup(resp.message || "Return failed");
        playBeep();
        showSuccessPopup("Book returned");
        const modalEl = document.getElementById("returnSuccessModal");
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
        setTimeout(() => {
            modal.hide();
            setTimeout(() => {
                if (!isSearchMode && currentCategory) openBooks(currentCategory);
                else {
                    const idx = booksData.findIndex(b=>b.qrcode && normalizeQrToken(b.qrcode) === token);
                    if (idx !== -1) {
                        booksData[idx].status = 'Available';
                        booksData[idx].borrowed_by = null;
                        booksData[idx].qrcode = null;
                        renderBooksTable(booksData, currentCategory);
                    } else {
                        renderBooksTable([], currentCategory);
                    }
                }
            }, 220);
        }, 3000);
    }).catch(()=> showErrorPopup("Return failed"));
}

/* Download QR image */
function downloadQRCode(qrText, bookId, title) {
    const token = normalizeQrToken(qrText);
    if (!token || !token.startsWith("RET-")) {
        alert("Invalid QR code data.");
        return;
    }
    const url = generateQrUrl(token, 800);
    let safeTitle = (title || "Book").toString().replace(/[^a-z0-9_\- ]/gi, "_").substring(0, 60);
    const fileName = `${safeTitle}_${token}.png`;
    fetch(url)
        .then(response => {
            if (!response.ok) throw new Error("QR fetch failed");
            return response.blob();
        })
        .then(blob => {
            const blobUrl = URL.createObjectURL(blob);
            const link = document.createElement("a");
            link.href = blobUrl;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(blobUrl);
        })
        .catch(()=> alert("Failed to download QR code. Please try again."));
}

/* Open edit modal (loads existing image preview) */
function openEdit(id) {
    const book = booksData.find(b => b.id == id);
    if (!book) return showAlert("Book not found");

    document.getElementById('edit_book_id').value = book.id;
    document.getElementById('edit_category').value = currentCategory;
    document.getElementById('edit_title').value = book.title || '';
    document.getElementById('edit_author').value = book.author || '';
    document.getElementById('edit_year').value = book.year || '';

    const preview = document.getElementById("edit_image_preview");
    if (book.book_image) {
        preview.src = "book_images/" + book.book_image;
        preview.style.display = "block";
    } else {
        preview.style.display = "none";
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById("editModal")).show();
}

/* Edit form: use FormData to support optional image upload */
document.getElementById('editForm').addEventListener('submit', function(e){
    e.preventDefault();
    const id = document.getElementById('edit_book_id').value;
    const category = document.getElementById('edit_category').value;
    const title = document.getElementById('edit_title').value.trim();
    const author = document.getElementById('edit_author').value.trim();
    const year = document.getElementById('edit_year').value.trim();
    const imgFile = document.getElementById('edit_image').files[0];

    if (!title || !author) return showAlert("Title and author required");

    const form = new FormData();
    form.append('action','edit');
    form.append('book_id', id);
    form.append('category', category);
    form.append('title', title);
    form.append('author', author);
    form.append('year', year);
    if (imgFile) form.append('new_image', imgFile);

    fetch('', { method:'POST', body: form })
        .then(r=>r.json())
        .then(resp=>{
            showAlert(resp.message || "Updated");
            if (resp.success) location.reload();
        })
        .catch(()=> showErrorPopup("Error while updating"));
});

/* Delete */
function deleteBookAjax(id) {
    if (!confirm("Delete this book permanently?")) return;
    const f = new URLSearchParams();
    f.append('action','delete'); f.append('book_id', id); f.append('category', currentCategory);
    fetch('', { method:'POST', body: f })
        .then(r=>r.json())
        .then(resp=>{ showAlert(resp.message || "Delete response"); if (resp.success) location.reload(); })
        .catch(()=> showErrorPopup("Delete failed"));
}

/* LIVE SEARCH - debounced */
const searchBox = document.getElementById('titleSearch');
const searchResults = document.getElementById('searchResults');

searchBox.addEventListener('input', function () {
    const q = this.value.trim();
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        if (q === '') { searchResults.style.display = 'none'; return; }
        const f = new URLSearchParams();
        f.append('action', 'search'); f.append('query', q);
        fetch('', { method: 'POST', body: f })
            .then(r => r.json())
            .then(resp => {
                if (!resp.success) return;
                const books = resp.books || [];
                if (books.length === 0) {
                    searchResults.innerHTML = "<div class='p-2 text-muted'>No results found.</div>";
                    searchResults.style.display = 'block';
                    return;
                }
                let html = '';
                books.forEach(b => {
                    const bookBase64 = btoa(JSON.stringify(b));
                    html += `
                        <div class="p-2 border-bottom search-item" style="cursor:pointer;"
                             onclick="openSearchResult('${bookBase64}')">
                            <strong>[#${b.id}] ${escapeHtml(b.title)}</strong>
                            <div class="small text-muted">${escapeHtml(b.author)}</div>
                            <div class="small">Category: ${escapeHtml(b.category_label)}</div>
                        </div>`;
                });
                searchResults.innerHTML = html; searchResults.style.display = 'block';
            })
            .catch(()=>{ /* ignore */ });
    }, 200);
});

document.addEventListener('click', function(e){
    if (!searchBox.contains(e.target) && !searchResults.contains(e.target)) searchResults.style.display = 'none';
});

function openSearchResult(bookBase64) {
    isSearchMode = true;
    let bookObj = null;
    try {
        const decoded = atob(bookBase64);
        bookObj = JSON.parse(decoded);
    } catch (e) { return showAlert("Cannot open book result."); }
    booksData = [bookObj];
    currentCategory = bookObj.category_label;
    document.getElementById("modalTitle").textContent = "Search Result: " + (bookObj.title || "");
    renderBooksTable([bookObj], currentCategory);
    bootstrap.Modal.getOrCreateInstance(document.getElementById("booksModal")).show();
}

/* QR Drag & Drop handlers (for return) */
const dropArea = document.getElementById('dropArea');
const dropFile = document.getElementById('dropFile');
const dropPreview = document.getElementById('dropPreview');
const qrStatus = document.getElementById('qrStatus');

dropArea.addEventListener('click', ()=> dropFile.click());
dropFile.addEventListener('change', e=> { const f = e.target.files[0]; if (f) handleFile(f); });
dropArea.addEventListener('dragover', e=> { e.preventDefault(); dropArea.classList.add('dragover'); });
dropArea.addEventListener('dragleave', ()=> dropArea.classList.remove('dragover'));
dropArea.addEventListener('drop', e=> {
    e.preventDefault(); dropArea.classList.remove('dragover');
    const f = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) || null;
    if (f) handleFile(f);
});

function handleFile(file) {
    if (!file.type.startsWith('image/')) return showAlert("Please select an image file");
    const reader = new FileReader();
    reader.onload = function(ev){
        dropPreview.src = ev.target.result; dropPreview.style.display = 'block';
        decodeImage(ev.target.result);
    };
    reader.readAsDataURL(file);
}

function decodeImage(dataUrl) {
    qrStatus.textContent = "Decoding...";
    const img = new Image();
    img.onload = function () {
        const canvas = document.createElement("canvas");
        const ctx = canvas.getContext("2d");
        canvas.width = 600; canvas.height = 600;
        ctx.fillStyle = "#ffffff"; ctx.fillRect(0,0,canvas.width,canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        canvas.toBlob(blob => {
            const blobUrl = URL.createObjectURL(blob);
            codeReader.decodeFromImageUrl(blobUrl)
                .then(result => {
                    try {
                        let token = String(result.text || "").normalize("NFKC");
                        token = token.replace(/[\uFEFF\x00-\x1F\x7F]/g, '').replace(/\s+/gu, '');
                        if (!/^RET-[A-Fa-f0-9]{32}$/.test(token)) {
                            qrStatus.textContent = "Invalid QR"; showErrorPopup("Wrong QR Code"); URL.revokeObjectURL(blobUrl); return;
                        }
                        qrStatus.textContent = "Decoded: " + token;
                        returnViaQr(token).then(resp => {
                            if (!resp.success) { showErrorPopup(resp.message || "Return failed"); qrStatus.textContent = "Return failed"; URL.revokeObjectURL(blobUrl); return; }
                            playBeep(); showSuccessPopup("Book returned");
                            const modalEl = document.getElementById("returnSuccessModal");
                            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                            modal.show();
                            setTimeout(() => {
                                modal.hide();
                                setTimeout(() => {
                                    if (!isSearchMode && currentCategory) openBooks(currentCategory);
                                    else {
                                        const idx = booksData.findIndex(b=>b.qrcode && normalizeQrToken(b.qrcode) === token);
                                        if (idx !== -1) {
                                            booksData[idx].status = 'Available';
                                            booksData[idx].borrowed_by = null;
                                            booksData[idx].qrcode = null;
                                            renderBooksTable(booksData, currentCategory);
                                        } else {
                                            renderBooksTable([], currentCategory);
                                        }
                                    }
                                }, 220);
                            }, 3000);
                            URL.revokeObjectURL(blobUrl);
                        }).catch(()=>{ showErrorPopup("Return failed"); URL.revokeObjectURL(blobUrl); });
                    } catch (e) { showErrorPopup("Unable to decode QR image"); URL.revokeObjectURL(blobUrl); }
                })
                .catch(()=>{ qrStatus.textContent = "Unreadable QR"; showErrorPopup("Unable to decode QR image"); URL.revokeObjectURL(blobUrl); });
        }, "image/png");
    };
    img.onerror = () => showErrorPopup("Invalid image file");
    img.src = dataUrl;
}

/* beep */
function playBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const o = ctx.createOscillator();
        const g = ctx.createGain();
        o.type = 'sine'; o.frequency.value = 880;
        o.connect(g); g.connect(ctx.destination);
        o.start();
        g.gain.setValueAtTime(0.0001, ctx.currentTime);
        g.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + 0.01);
        g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.25);
        o.stop(ctx.currentTime + 0.26);
    } catch(e) { /* ignore */ }
}

/* Edit modal image preview */
document.getElementById("edit_image").addEventListener("change", function() {
    const file = this.files[0];
    const preview = document.getElementById("edit_image_preview");
    if (!file) { preview.style.display = "none"; return; }
    const reader = new FileReader();
    reader.onload = e => { preview.src = e.target.result; preview.style.display = "block"; };
    reader.readAsDataURL(file);
});

document.getElementById("logoutBtn").addEventListener("click", function () {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "logout.php";
    }
});

</script>
</body>
</html>
