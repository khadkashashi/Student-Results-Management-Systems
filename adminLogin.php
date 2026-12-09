<?php
session_start();
include("database.php");

// If already logged in, redirect
if (isset($_SESSION['admin'])) {
    header("Location: admin_dashboard.php");
    exit();
}

// Login logic
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Query the database for the admin
    $result = $conn->query("SELECT * FROM admins WHERE email='$email'");

    if ($result && $result->num_rows === 1) {
        $admin = $result->fetch_assoc();

        // Verify password using password_verify()
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin'] = $admin['fname']; // Store admin name in session
            header("Location: admin_dashboard.php");
            exit();
        } else {
            echo "<script>alert('Incorrect password.');</script>";
        }
    } else {
        echo "<script>alert('Email not found.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<style>
    body {
        margin: 0;
        font-family: sans-serif;
        background-image: url('7.jpg');
        background-size: cover;
        background-position: center;
        height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .header {
        width: 100%;
        background: #006400; /* dark green */
        color: white;
        text-align: center;
        padding: 20px 0;
        font-size: 22px;
        font-weight: bold;
        box-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }
    .container {
        background: rgba(255, 255, 255, 0.95);
        padding: 30px;
        border-radius: 10px;
        width: 350px;
        box-shadow: 0 0 10px rgba(0,0,0,0.2);
        text-align: center;
        margin-top: 60px;
    }
    h2 {
        color: rgb(2, 109, 24);
        margin-bottom: 20px;
    }
    input {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 5px;
        border: 1px solid #aaa;
        font-size: 14px;
    }
    button {
        width: 100%;
        background: rgb(2, 109, 24);
        color: white;
        border: none;
        padding: 10px;
        border-radius: 5px;
        cursor: pointer;
    }
    button:hover {
        background: rgb(1, 85, 19);
    }
</style>
</head>
<body>
    <!-- Green Header -->
    <div class="header">
        Welcome To Student Results Management System
    </div>

    <!-- Login Box -->
    <div class="container">
        <h2>Admin Login</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
    </div>
</body>
</html>
