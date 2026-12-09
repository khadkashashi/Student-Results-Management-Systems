<?php
include "database.php";

if (!isset($_GET['exam_id'])) exit;
$exam_id = intval($_GET['exam_id']);

// Fetch exam
$sql = "SELECT e.*, c.name AS class_name
        FROM exams e
        JOIN classes c ON e.class_name = c.name
        WHERE e.id = $exam_id";
$exam = $conn->query($sql)->fetch_assoc();
if (!$exam) exit('Exam not found');

// Fetch subjects
$sql2 = "SELECT s.subject_name, s.subject_code,
                es.exam_date, es.full_marks, es.theory_marks, es.practical_marks
         FROM exam_subjects es
         JOIN subjects s ON es.subject_id = s.id
         WHERE es.exam_id = $exam_id";
$result = $conn->query($sql2);
if ($result->num_rows == 0) exit('No subjects found.');

// Excel headers
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Exam_Routine_{$exam['class_name']}.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr>
        <td colspan='6' style='background:#007bff; color:white; font-weight:bold;'>
        Exam: " . htmlspecialchars($exam['name']) . " | Class: " . htmlspecialchars($exam['class_name']) .
        " | Faculty: " . htmlspecialchars($exam['faculty']) . "</td>
      </tr>";
echo "<tr style='background:#f2f2f2; font-weight:bold;'>
        <td>Subject Code</td>
        <td>Subject Name</td>
        <td>Exam Date</td>
        <td>Full Marks</td>
        <td>Theory</td>
        <td>Practical</td>
      </tr>";

while ($sub = $result->fetch_assoc()) {
    echo "<tr>
            <td>" . htmlspecialchars($sub['subject_code']) . "</td>
            <td>" . htmlspecialchars($sub['subject_name']) . "</td>
            <td>" . ($sub['exam_date'] ?? '-') . "</td>
            <td>" . $sub['full_marks'] . "</td>
            <td>" . $sub['theory_marks'] . "</td>
            <td>" . $sub['practical_marks'] . "</td>
          </tr>";
}
echo "</table>";
exit;
?>
