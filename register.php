<?php
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = htmlspecialchars($_POST['username']);
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // ✅ Check if passwords match
    if ($password !== $confirm_password) {
        echo "<script>alert('Error: Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    // ✅ Hash the password after confirming match
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // ✅ Check if username or email already exists
    $check_stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Error: Username or Email already exists!'); window.history.back();</script>";
    } else {
        // ✅ Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hashed_password);

        if ($stmt->execute()) {
            echo "<script>alert('Registration successful! You can now log in.'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('Error: Registration failed. Try again!');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Page</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" type="image/png" href="img/reg.png">

</head>
<body>
<div class="jp-rain"></div>
    <div class="form-container">
        <img src="image.png" alt="error" width="200px" height="80">
        <h2>Register Page</h2>
        <form method="POST" onsubmit="return validatePassword()">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" id="password" placeholder="Password" required>
            <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" required>
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>

    <script>
    function validatePassword() {
        const password = document.getElementById("password").value;
        const confirm = document.getElementById("confirm_password").value;
        if (password !== confirm) {
            alert("Passwords do not match!");
            return false;
        }
        return true;
    }
    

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
