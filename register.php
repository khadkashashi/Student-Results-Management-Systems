<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ Safely get all form inputs
    $first_name   = $_POST['first_name'] ?? '';
    $middle_name  = $_POST['middle_name'] ?? '';
    $last_name    = $_POST['last_name'] ?? '';
    $dob          = $_POST['dob'] ?? '';
    $mother_name  = $_POST['mother_name'] ?? '';
    $father_name  = $_POST['father_name'] ?? '';
    $class_name   = $_POST['class_name'] ?? '';
    $section      = $_POST['section'] ?? '';
    $faculty      = $_POST['faculty'] ?? '';
    $symbol_no    = $_POST['symbol_no'] ?? '';
    $email        = $_POST['email'] ?? '';
    $contact      = $_POST['contact'] ?? '';
    $gender       = $_POST['gender'] ?? '';

    // ✅ Combine selected subjects safely
    $subjects = isset($_POST['subjects']) ? implode(",", $_POST['subjects']) : '';

    // ✅ Age validation
    $today     = new DateTime();
    $birthdate = new DateTime($dob);
    $age       = $today->diff($birthdate)->y;

    if ($age < 14) {
        echo "<script>alert('Student must be at least 14 years old.'); window.location='admin_dashboard.php';</script>";
        exit();
    }

    // ✅ Connect to database
    $conn = new mysqli("localhost", "root", "", "studentresult");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // ✅ Get current season
    $seasonRes = $conn->query("SELECT id FROM seasons WHERE is_current = 1 LIMIT 1");
    if ($seasonRes->num_rows === 0) {
        echo "<script>alert('⚠ No current season is set.'); window.location='admin_dashboard.php';</script>";
        $conn->close();
        exit();
    }
    $season_id = $seasonRes->fetch_assoc()['id'];

    // ✅ Prevent duplicate symbol_no for same class/section/faculty/season
    $checkStmt = $conn->prepare("
        SELECT 1 FROM student_seasons 
        WHERE symbol_no = ? AND season_id = ? AND class_name = ? AND section = ? AND faculty = ?
    ");
    $checkStmt->bind_param("sisss", $symbol_no, $season_id, $class_name, $section, $faculty);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        echo "<script>alert('This symbol number already exists for the selected class, section, faculty, and season.'); window.location='admin_dashboard.php';</script>";
        $checkStmt->close();
        $conn->close();
        exit();
    }
    $checkStmt->close();

    // ✅ Insert student into 'students' table
    $stmt = $conn->prepare("
        INSERT INTO students 
        (first_name, middle_name, last_name, dob, mother_name, father_name, email, contact, gender, faculty, subjects, class_name, section, symbol_no) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "ssssssssssssss",
        $first_name, $middle_name, $last_name, $dob, $mother_name, $father_name,
        $email, $contact, $gender, $faculty, $subjects, $class_name, $section, $symbol_no
    );

    if ($stmt->execute()) {
        $student_id = $stmt->insert_id;
        $stmt->close();

        // ✅ Insert into 'student_seasons' table
        $seasonStmt = $conn->prepare("
            INSERT INTO student_seasons 
            (student_id, season_id, class_name, section, faculty, symbol_no, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'Active')
        ");
        $seasonStmt->bind_param("iissss", $student_id, $season_id, $class_name, $section, $faculty, $symbol_no);
        $seasonStmt->execute();
        $seasonStmt->close();

        echo "<script>alert('Student registered successfully in current season!'); window.location='admin_dashboard.php';</script>";
    } else {
        echo "<script>alert('Error: " . $stmt->error . "'); window.location='admin_dashboard.php';</script>";
        $stmt->close();
    }

    $conn->close();
} else {
    header("Location: admin_dashboard.php");
    exit();
}
?>
