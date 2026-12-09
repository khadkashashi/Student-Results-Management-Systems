<?php
include "database.php";

if (!isset($_GET['exam_id'])) exit;

$exam_id = intval($_GET['exam_id']);

// Fetch exam details
$sql = "SELECT e.*, c.name AS class_name
        FROM exams e
        JOIN classes c ON e.class_name = c.name
        WHERE e.id = $exam_id";
$exam = $conn->query($sql)->fetch_assoc();
if (!$exam) exit('Exam not found');

// Fetch subjects + marks
$sql2 = "SELECT s.subject_name, s.subject_code,
                es.exam_date, es.full_marks, es.theory_marks, es.practical_marks
         FROM exam_subjects es
         JOIN subjects s ON es.subject_id = s.id
         WHERE es.exam_id = $exam_id";
$result = $conn->query($sql2);
if ($result->num_rows == 0) exit('No subjects found.');

echo "<h3>Exam Routine - " . htmlspecialchars($exam['name']) . "</h3>";
echo "<p>Class: " . htmlspecialchars($exam['class_name']) . 
     " | Faculty: " . htmlspecialchars($exam['faculty']) . "</p>";

echo "<table border='1' cellspacing='0' cellpadding='6' style='width:100%; border-collapse:collapse;'>";
echo "<tr style='background:#007bff; color:white;'>
        <th>Subject Code</th>
        <th>Subject Name</th>
        <th>Exam Date</th>
        <th>Full Marks</th>
        <th>Theory</th>
        <th>Practical</th>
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

// ✅ Buttons BELOW table (right side)
echo "<div style='text-align:right; margin-top:12px;'>
        <a href='exportRoutine.php?exam_id=$exam_id' 
           style='background:#17a2b8; color:white; padding:6px 12px; text-decoration:none; border-radius:5px; margin-right:8px;'>
           📥 Export to Excel
        </a>
        <button onclick='window.print()' 
           style='background:#28a745; color:white; padding:6px 12px; border:none; border-radius:5px; cursor:pointer;'>
           🖨 Print Routine
        </button>
      </div>";
?>
