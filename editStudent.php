<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

include("database.php");

$id = intval($_GET['id'] ?? 0);
if ($id === 0) {
    echo "Invalid student ID";
    exit();
}

// Fetch student data
$student = $conn->query("SELECT * FROM students WHERE id=$id")->fetch_assoc();
$student_season = $conn->query("SELECT * FROM student_seasons WHERE student_id=$id")->fetch_assoc();

// Handle update
if (isset($_POST['update'])) {
    $fname = $conn->real_escape_string($_POST['first_name']);
    $mname = $conn->real_escape_string($_POST['middle_name']);
    $lname = $conn->real_escape_string($_POST['last_name']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $email = $conn->real_escape_string($_POST['email']);
    $contact = $_POST['contact'];

    // Update students table
    $conn->query("UPDATE students SET 
        first_name='$fname', middle_name='$mname', last_name='$lname', 
        dob='$dob', gender='$gender', email='$email', contact='$contact' 
        WHERE id=$id");

    echo "<script>alert('Student updated successfully'); window.location='viewstudentsbyTeacher.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Student</title>
<style>
body { font-family: Arial; margin: 20px; }
input, select { padding: 6px; margin-bottom: 10px; width: 100%; }
button { padding: 8px 12px; }
</style>
</head>
<body>
<h2>Edit Student - ID <?= $student['id'] ?></h2>
<form method="post">
    <label>First Name:</label>
    <input type="text" name="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required>

    <label>Middle Name:</label>
    <input type="text" name="middle_name" value="<?= htmlspecialchars($student['middle_name']) ?>">

    <label>Last Name:</label>
    <input type="text" name="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required>

    <label>DOB:</label>
    <input type="date" name="dob" value="<?= $student['dob'] ?>" required>

    <label>Gender:</label>
    <select name="gender" required>
        <option value="Male" <?= $student['gender']=='Male'?'selected':'' ?>>Male</option>
        <option value="Female" <?= $student['gender']=='Female'?'selected':'' ?>>Female</option>
    </select>

    <label>Email:</label>
    <input type="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" required>

    <label>Contact:</label>
    <input type="text" name="contact" value="<?= $student['contact'] ?>" required>

    <button type="submit" name="update">Update Student</button>
</form>
</body>
</html>
