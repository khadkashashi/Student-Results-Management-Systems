<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "studentresult");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $season_name = $_POST['season_name'];
    $is_current  = isset($_POST['is_current']) ? 1 : 0;

    if ($is_current == 1) {
        // Reset previous current season
        $conn->query("UPDATE seasons SET is_current = 0");
    }

    $stmt = $conn->prepare("INSERT INTO seasons (name, is_current) VALUES (?, ?)");
    $stmt->bind_param("si", $season_name, $is_current);

    if ($stmt->execute()) {
        echo "Season added successfully!";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Season</title>
</head>
<body>
    <h2>Add New Season</h2>
    <form method="post">
        Season Name: <input type="text" name="season_name" placeholder="2024-2025" required><br><br>
        Set as Current: <input type="checkbox" name="is_current" value="1"><br><br>
        <input type="submit" value="Add Season">
    </form>
</body>
</html>
