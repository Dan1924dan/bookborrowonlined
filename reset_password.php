<?php
require "db.php";

if (!isset($_GET['token'])) {
    die("Invalid reset link.");
}

$token = $_GET['token'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newPass = password_hash($_POST["new_password"], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL WHERE reset_token=?");
    $stmt->bind_param("ss", $newPass, $token);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo "<script>alert('Password updated successfully!'); window.location='login.php';</script>";
        exit();
    } else {
        echo "<script>alert('Invalid or expired token');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Reset Password</title>
<link rel="stylesheet" href="css/styles.css">
</head>
<body>

<div class="form-container">
    <h2>Reset Password</h2>

    <form method="POST">
        <input type="password" name="new_password" placeholder="New password" required>
        <button type="submit">Change Password</button>
    </form>

</div>

</body>
</html>
