<?php
session_start();
require_once "db.php";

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

if (!isset($_GET["category"])) {
    echo json_encode(["success" => false, "message" => "No category provided"]);
    exit();
}

$cat = $_GET["category"];

if (!isset($genreTables[$cat])) {
    echo json_encode(["success" => false, "message" => "Invalid category"]);
    exit();
}

$table = $genreTables[$cat];

$rows = [];
$q = $conn->query("SELECT * FROM `$table` ORDER BY id DESC");

while ($r = $q->fetch_assoc()) {
    $rows[] = $r;
}

echo json_encode(["success" => true, "rows" => $rows]);
exit();
?>
