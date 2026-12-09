<?php
session_start();
include("database.php");

if (!isset($_SESSION['teacher'])) {
    header("Location: teacherlogin.php");
    exit();
}

$teacher_id = $_SESSION['teacher'];

// Current season
$seasonRow = $conn->query("SELECT id, name FROM seasons WHERE is_current=1 LIMIT 1")->fetch_assoc();
$currentSeasonId = $seasonRow['id'] ?? 0;
$currentSeasonName = $seasonRow['name'] ?? '';
if (!$currentSeasonId) exit("Current season not set.");

// Define display terms
$terms = ['1st Term', '2nd Term', '3rd Term', 'Final Term'];

// Map DB names to display terms
$termMapping = [
    '1st-term'   => '1st Term',
    '2nd term'   => '2nd Term',
    '3rd term'   => '3rd Term',
    'final term' => 'Final Term'
];

// Fetch students for teacher
$students = $conn->query("
    SELECT st.id, st.first_name, st.last_name, ss.class_name, ss.faculty
    FROM students st
    JOIN student_seasons ss ON st.id = ss.student_id
    WHERE ss.season_id = $currentSeasonId
      AND EXISTS (
          SELECT 1
          FROM teacher_subjects ts
          JOIN subjects s ON ts.subject_id = s.id
          WHERE ts.teacher_id = $teacher_id
            AND s.class_name = ss.class_name
            AND s.faculty = ss.faculty
      )
    ORDER BY ss.class_name, ss.faculty, st.first_name
");

// Fetch all exams
$examSchedule = [];
$examResult = $conn->query("SELECT id, name, class_name, faculty FROM exams");
while($row = $examResult->fetch_assoc()){
    $key = strtolower(trim($row['name'])); 
    $displayName = $termMapping[$key] ?? $row['name'];
    $examSchedule[$displayName][$row['class_name']][$row['faculty']] = $row['id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Students - Current Season</title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f9f9f9; }
table { border-collapse: collapse; width: 100%; background: #fff; margin-top:20px; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
th { background: #f2f2f2; }
a.btn, button.btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; background:#4CAF50; color:#fff; border:none; cursor:pointer; }
button.btn:disabled, a.btn.disabled { background:#ccc; cursor:not-allowed; text-decoration: none; }
</style>
</head>
<body>
<h2>Students (Current Session: <?= htmlspecialchars($currentSeasonName) ?>)</h2>

<table>
<thead>
<tr>
    <th>Name</th>
    <th>Class</th>
    <th>Faculty</th>
    <?php foreach($terms as $term): ?>
        <th><?= $term ?></th>
    <?php endforeach; ?>
</tr>
</thead>
<tbody>
<?php if($students && $students->num_rows > 0): ?>
    <?php while($stu = $students->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($stu['first_name'].' '.$stu['last_name']) ?></td>
        <td><?= htmlspecialchars($stu['class_name']) ?></td>
        <td><?= htmlspecialchars($stu['faculty']) ?></td>
        <?php foreach($terms as $term): 
            $examId = $examSchedule[$term][$stu['class_name']][$stu['faculty']] ?? 0;
        ?>
            <td>
                <?php if($examId): ?>
                    <a class="btn" href="assignMarks.php?student_id=<?= $stu['id'] ?>&exam_id=<?= $examId ?>">Assign Marks</a>
                <?php else: ?>
                    <button class="btn" disabled>Assign Marks</button>
                <?php endif; ?>
            </td>
        <?php endforeach; ?>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
<tr><td colspan="<?= 3 + count($terms) ?>">No students found for this teacher in the current season.</td></tr>
<?php endif; ?>
</tbody>
</table>
</body>
</html>
