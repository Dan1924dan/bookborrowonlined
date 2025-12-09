<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, $hashed_password);
        $stmt->fetch();
    
        if ($hashed_password !== null && password_verify($password, $hashed_password)) {
            $_SESSION['username'] = $username;
            echo "<script>
                    if (confirm('Login successful! Welcome, $username. Proceed to dashboard?')) {
                        window.location.href = 'addbook.php';
                    } else {
                        window.location.href = 'login.php';
                    }
                  </script>";
            exit();
        } else {
            echo "<script>alert('Invalid password');</script>";
        }
    } else {
        echo "<script>alert('No account found with this email');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Book Borrower</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" type="image/png" href="img/login.png">
</head>
<body>
<div class="jp-rain"></div>
    <div class="form-container">
        <img src="image.png" alt="Bookify Logo" width="280" height="100">
        <h2>Welcome Back!</h2>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit">Login</button>

            <!-- NEW Forgot Password Button -->
            <a href="forgot_password.php" class="forgot-btn" style="
                display:block;
                margin-top:10px;
                text-align:center;
                color:#007bff;
                text-decoration:none;
                font-size:14px;
            ">Forgot Password?</a>
        </form>

        <p>Don't have an account? <a href="register.php">Register here</a></p>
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
</body>
</html>
