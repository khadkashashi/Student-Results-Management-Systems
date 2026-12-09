<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: adminLogin.php");
    exit();
}

require 'database.php';

if(empty($_POST['students'])){
    die("No students selected.");
}

// --- Get current season ---
$current_season = $conn->query("SELECT id FROM seasons WHERE is_current=1 LIMIT 1")->fetch_assoc();
if(!$current_season) die("No current season set.");
$current_season_id = $current_season['id'];

// --- Class 12 ---
$class12 = '12';

$conn->begin_transaction();
try{
    $stmt = $conn->prepare("
        INSERT INTO student_seasons (student_id, season_id, class_name, section, faculty, symbol_no, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Active')
    ");

    foreach($_POST['students'] as $sid => $data){
        if(!isset($data['selected'])) continue;

        $faculty = $data['faculty'];
        $symbol_no = $data['symbol_no'];
        $section = $data['section'];

        // Check if already promoted
        $check = $conn->prepare("SELECT id FROM student_seasons WHERE student_id=? AND season_id=? AND class_name=? LIMIT 1");
        $check->bind_param("iis", $sid, $current_season_id, $class12);
        $check->execute();
        $res = $check->get_result();
        if($res->num_rows > 0) {
            $check->close();
            continue; // Skip already promoted
        }
        $check->close();

        // Insert promotion
        $stmt->bind_param("iissss", $sid, $current_season_id, $class12, $section, $faculty, $symbol_no);
        $stmt->execute();
    }

    $stmt->close();
    $conn->commit();
    header("Location: promote.php?msg=PromotedSuccessfully");
}catch(Exception $e){
    $conn->rollback();
    die("Promotion failed: ".$e->getMessage());
}
?>
