<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
include "database.php"; // DB connection
if(!isset($_GET['id'])) {
    exit("No exam selected.");
}

$exam_id = intval($_GET['id']);

// First, delete all associated subjects
$conn->query("DELETE FROM exam_subjects WHERE exam_id=$exam_id");

// Then, delete the exam itself
$conn->query("DELETE FROM exams WHERE id=$exam_id");

// Redirect back to Manage Exams page
header("Location: manageExams.php");
exit();
?>
