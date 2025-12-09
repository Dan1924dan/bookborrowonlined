<?php
require "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    $email = $_POST['email'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // 1. Check if passwords match
    if ($new_pass !== $confirm_pass) {
        echo "<script>alert('Passwords do not match.'); window.location='forgot_password.php';</script>";
        exit();
    }

    // 2. Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        echo "<script>alert('Email not found.'); window.location='forgot_password.php';</script>";
        exit();
    }

    // 3. Hash the new password
    $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);

    // 4. Update database
    $stmt2 = $conn->prepare("UPDATE users SET password=? WHERE email=?");
    $stmt2->bind_param("ss", $hashed_password, $email);
    $stmt2->execute();

    echo "<script>
            alert('Your password has been successfully updated.');
            window.location='login.php';
          </script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<div class="form-container">
    <h2>Reset Password</h2>
    <p>Enter your email and create a new password.</p>

    <form method="POST">
        <input type="email" name="email" placeholder="Enter your email" required>

        <input type="password" name="new_password" placeholder="New Password" required>

        <input type="password" name="confirm_password" placeholder="Confirm Password" required>

        <button type="submit">Update Password</button>
    </form>

    <a href="login.php" style="display:block;margin-top:10px;text-align:center;">Back to Login</a>
</div>

</body>
</html>
