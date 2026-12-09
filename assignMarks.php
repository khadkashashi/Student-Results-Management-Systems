<?php
session_start();
include("database.php");

if (!isset($_SESSION['teacher'])) {
    header("Location: teacherLogin.php");
    exit();
}

if (!isset($_GET['student_id']) || !isset($_GET['exam_id'])) {
    exit("Invalid request.");
}

$student_id = intval($_GET['student_id']);
$exam_id = intval($_GET['exam_id']);
$teacher_id = intval($_SESSION['teacher']);

// ------------------------------
// Fetch student info
// ------------------------------
$student = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
if (!$student) exit("Student not found");

// ------------------------------
// Fetch exam info
// ------------------------------
$exam = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();
if (!$exam) exit("Exam not found");

// ------------------------------
// Fetch subjects for this teacher + student's class + faculty
// ------------------------------
$class_name = $conn->real_escape_string($student['class_name']);
$faculty = $conn->real_escape_string($student['faculty']);

$query = "
    SELECT s.id, s.subject_name, s.subject_code,
           es.theory_marks, es.practical_marks, es.full_marks, s.is_compulsory
    FROM subjects s
    JOIN teacher_subjects ts ON ts.subject_id = s.id
    JOIN exam_subjects es ON es.subject_id = s.id
    WHERE es.exam_id = $exam_id
      AND ts.teacher_id = $teacher_id
      AND s.class_name = '$class_name'
      AND s.faculty = '$faculty'
";
$subjectResult = $conn->query($query);

$subjects = [];
while ($row = $subjectResult->fetch_assoc()) {
    $row['type'] = $row['is_compulsory'] ? 'compulsory' : 'optional';
    $subjects[$row['id']] = $row;
}

// ------------------------------
// Fetch already assigned marks
// ------------------------------
$assignedMarks = [];
$res = $conn->query("
    SELECT subject_id, theory_score, practical_score, grade, status 
    FROM results 
    WHERE student_id=$student_id AND exam_id=$exam_id
");
while ($r = $res->fetch_assoc()) {
    $assignedMarks[$r['subject_id']] = (array)$r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assign Marks</title>
<style>
table { border-collapse: collapse; width: 100%; margin-top: 20px; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
th { background-color: #f4f4f4; }
input[type="number"] { width: 80px; }
.optional { background-color: #fff9c4; }
#summary { margin-top: 20px; font-size: 16px; font-weight: bold; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; border-radius: 10px;}
</style>
</head>
<body>

<h2>Assign Marks for 
    <?php echo htmlspecialchars(trim($student['first_name'].' '.$student['middle_name'].' '.$student['last_name'])); ?>
    (<?php echo htmlspecialchars($exam['name']); ?>)
</h2>

<form method="post" action="saveMarks.php" id="marksForm">
<input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
<input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">

<table id="marksTable">
<tr>
<th>Subject Name</th>
<th>Code</th>
<th>Theory (Max)</th>
<th>Assign Theory</th>
<th>Practical (Max)</th>
<th>Assign Practical</th>
<th>Full Marks</th>
<th>Grade</th>
<th>Pass/Fail</th>
</tr>

<?php 
if (empty($subjects)) {
    echo "<tr><td colspan='9' style='color:red;'>⚠️ No subjects found for this teacher in this exam.</td></tr>";
} else {
    foreach ($subjects as $sub): 
        $assigned_theory = $assignedMarks[$sub['id']]['theory_score'] ?? "";
        $assigned_practical = $assignedMarks[$sub['id']]['practical_score'] ?? "";
?>
<tr class="<?php echo ($sub['type']=='optional') ? 'optional' : ''; ?>">
<td><?php echo htmlspecialchars($sub['subject_name']); ?></td>
<td><?php echo htmlspecialchars($sub['subject_code']); ?></td>
<td><?php echo $sub['theory_marks']; ?></td>
<td><input type="number" min="0" max="<?php echo $sub['theory_marks']; ?>" data-max="<?php echo $sub['theory_marks']; ?>" name="marks[<?php echo $sub['id']; ?>][theory]" value="<?php echo $assigned_theory; ?>" class="theory"></td>
<td><?php echo $sub['practical_marks']; ?></td>
<td><input type="number" min="0" max="<?php echo $sub['practical_marks']; ?>" data-max="<?php echo $sub['practical_marks']; ?>" name="marks[<?php echo $sub['id']; ?>][practical]" value="<?php echo $assigned_practical; ?>" class="practical"></td>
<td><?php echo $sub['full_marks']; ?></td>
<td class="grade">-</td>
<td class="status">-</td>
</tr>
<?php 
    endforeach; 
} 
?>
</table>

<div id="summary">
    Total Marks: <span id="totalScored">0</span> / <span id="totalFull">0</span> |
    Percentage: <span id="percentage">0%</span> |
    Grade: <span id="grade">-</span> |
    Status: <span id="overallStatus">-</span>
</div>

<br>
<button type="submit">Save Marks</button>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const rows = document.querySelectorAll("#marksTable tr");
    const totalScoredEl = document.getElementById("totalScored");
    const totalFullEl = document.getElementById("totalFull");
    const percentEl = document.getElementById("percentage");
    const gradeEl = document.getElementById("grade");
    const overallStatusEl = document.getElementById("overallStatus");

    function getGrade(percent) {
        if (percent >= 90) return "A+";
        if (percent >= 80) return "A";
        if (percent >= 70) return "B+";
        if (percent >= 60) return "B";
        if (percent >= 50) return "C";
        if (percent >= 40) return "D";
        return "E";
    }

    function updateSummary() {
        let totalScore = 0, totalFull = 0, anyFail = false;

        rows.forEach(row => {
            const theory = row.querySelector(".theory");
            const practical = row.querySelector(".practical");
            const statusCell = row.querySelector(".status");
            const gradeCell = row.querySelector(".grade");
            if (!theory || !practical) return;

            const maxT = parseInt(theory.dataset.max) || 0;
            const maxP = parseInt(practical.dataset.max) || 0;
            let valT = parseInt(theory.value) || 0;
            let valP = parseInt(practical.value) || 0;

            if (valT < 0) { theory.value = 0; valT = 0; }
            if (valT > maxT) { theory.value = maxT; valT = maxT; }
            if (valP < 0) { practical.value = 0; valP = 0; }
            if (valP > maxP) { practical.value = maxP; valP = maxP; }

            const total = valT + valP;
            const full = maxT + maxP;
            const percent = full ? (total / full) * 100 : 0;

            // Per-subject NG logic
            const fail = (valT < maxT/2) || (valP < maxP/2);
            if (fail) {
                gradeCell.textContent = "NG";
                statusCell.textContent = "NG";
                statusCell.style.color = "red";
            } else {
                gradeCell.textContent = getGrade(percent);
                statusCell.textContent = "Pass";
                statusCell.style.color = "green";
            }

            totalScore += total;
            totalFull += full;
            if (fail) anyFail = true;
        });

        // Overall summary logic
        let percentOverall, gradeOverall;
        if (anyFail) {
            totalScore = 0;           // scored marks 0
            percentOverall = 0;       // 0%
            gradeOverall = "NG";      // Grade NG
        } else {
            percentOverall = totalFull ? ((totalScore / totalFull) * 100).toFixed(2) : 0;
            gradeOverall = getGrade(percentOverall);
        }

        totalScoredEl.textContent = totalScore;
        totalFullEl.textContent = totalFull;   // full marks still displayed
        percentEl.textContent = percentOverall + "%";
        gradeEl.textContent = gradeOverall;
        overallStatusEl.textContent = anyFail ? "Fail" : "Pass";
        overallStatusEl.style.color = anyFail ? "red" : "green";
    }

    document.querySelectorAll(".theory, .practical").forEach(input => {
        input.addEventListener("input", updateSummary);
    });

    updateSummary();
});
</script>

</body>
</html>
