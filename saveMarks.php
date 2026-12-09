<?php
session_start();
include("database.php");

// ------------------------
// Session & Teacher ID
// ------------------------
if (!isset($_SESSION['teacher'])) exit("Unauthorized access");

// Fix for session storage: either array or just ID
$teacher_id = is_array($_SESSION['teacher']) ? $_SESSION['teacher']['id'] : intval($_SESSION['teacher']);

// ------------------------
// Get POST data
// ------------------------
$student_id = intval($_POST['student_id'] ?? 0);
$exam_id = intval($_POST['exam_id'] ?? 0);
$marks = $_POST['marks'] ?? [];

if ($student_id <= 0 || $exam_id <= 0) exit("Invalid student or exam");

// ------------------------
// Loop through submitted marks
// ------------------------
foreach ($marks as $subject_id => $data) {
    $subject_id = intval($subject_id);
    $theory = isset($data['theory']) ? floatval($data['theory']) : 0;
    $practical = isset($data['practical']) ? floatval($data['practical']) : 0;

    // Fetch max marks for validation
    $subRow = $conn->query("
        SELECT theory_marks, practical_marks, full_marks 
        FROM exam_subjects 
        WHERE exam_id=$exam_id AND subject_id=$subject_id 
        LIMIT 1
    ")->fetch_assoc();

    if (!$subRow) continue;

    $maxTheory = floatval($subRow['theory_marks']);
    $maxPractical = floatval($subRow['practical_marks']);
    $fullMarks = floatval($subRow['full_marks']);

    // ------------------------
    // Validation: prevent negative or over max
    // ------------------------
    if ($theory < 0) $theory = 0;
    if ($practical < 0) $practical = 0;
    if ($theory > $maxTheory) $theory = $maxTheory;
    if ($practical > $maxPractical) $practical = $maxPractical;

    // ------------------------
    // Calculate total, grade, status
    // ------------------------
    $total = $theory + $practical;
    $percent = $fullMarks ? ($total / $fullMarks) * 100 : 0;

    if ($percent >= 90) $grade = 'A+';
    elseif ($percent >= 80) $grade = 'A';
    elseif ($percent >= 70) $grade = 'B+';
    elseif ($percent >= 60) $grade = 'B';
    elseif ($percent >= 50) $grade = 'C';
    elseif ($percent >= 40) $grade = 'D';
    else $grade = 'E';

    $status = ($theory < $maxTheory/2 || $practical < $maxPractical/2) ? 'Fail' : 'Pass';

    // ------------------------
    // Check if record exists
    // ------------------------
    $exists = $conn->query("
        SELECT id FROM results 
        WHERE student_id=$student_id AND subject_id=$subject_id AND exam_id=$exam_id
    ")->fetch_assoc();

    if ($exists) {
        // Update
        $conn->query("
            UPDATE results SET
                theory_score=$theory,
                practical_score=$practical,
                total_score=$total,
                grade='$grade',
                status='$status',
                teacher_id=$teacher_id,
                updated_at=NOW()
            WHERE id={$exists['id']}
        ");
    } else {
        // Insert new
        $conn->query("
            INSERT INTO results 
                (student_id, subject_id, exam_id, teacher_id, theory_score, practical_score, total_score, grade, status, created_at, updated_at)
            VALUES 
                ($student_id, $subject_id, $exam_id, $teacher_id, $theory, $practical, $total, '$grade', '$status', NOW(), NOW())
        ");
    }
}

// ------------------------
// Done
// ------------------------
echo "<script>alert('Marks saved successfully!'); window.location='publishResults.php';</script>";
