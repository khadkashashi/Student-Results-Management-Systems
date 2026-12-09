<?php
session_start();
include("database.php");

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Ensure student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: studentLogin.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch student details
$stmt = $conn->prepare("SELECT first_name, last_name, class_name, faculty FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($first_name, $last_name, $student_class, $student_faculty);
$stmt->fetch();
$stmt->close();
$student_name = $first_name . ' ' . $last_name;

// Fetch exams for student's class and faculty
$exams = [];
$stmt = $conn->prepare("SELECT id, name FROM exams WHERE class_name = ? AND faculty = ? ORDER BY id DESC");
$stmt->bind_param("ss", $student_class, $student_faculty);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $exams[] = $row;
}
$stmt->close();

// Initialize variables
$results = [];
$grand_total = 0;
$max_total_marks = 0;
$percentage = 0;
$sum_grade = '';
$selected_exam_name = '';

if (isset($_POST['search'])) {
    $exam_id = $_POST['exam_id'];

    // Get exam name
    $stmt = $conn->prepare("SELECT name FROM exams WHERE id = ?");
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $stmt->bind_result($selected_exam_name);
    $stmt->fetch();
    $stmt->close();

    // Fetch student exam results
    $stmt = $conn->prepare("
        SELECT 
            s.subject_name AS subject,
            es.full_marks,
            es.theory_marks AS theory_full,
            es.practical_marks AS practical_full,
            r.theory_score,
            r.practical_score,
            r.total_score,
            r.grade,
            r.status
        FROM results r
        JOIN subjects s ON r.subject_id = s.id
        JOIN exam_subjects es ON es.subject_id = s.id AND es.exam_id = r.exam_id
        WHERE r.student_id = ? AND r.exam_id = ?
    ");
    $stmt->bind_param("ii", $student_id, $exam_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $temp_results = [];
    $max_total_marks = 0;

    while ($row = $res->fetch_assoc()) {
        $max_total_marks += $row['full_marks'];
        $temp_results[] = $row;
    }
    $stmt->close();

    // Apply NG logic per subject
    $grand_total = 0;
    $has_fail = false;
    $results = [];

    foreach ($temp_results as $row) {
        if ($row['grade'] === 'E' || strtolower($row['status']) === 'fail') {
            $row['display_grade'] = 'NG';
            $row['theory_score'] = 0;
            $row['practical_score'] = 0;
            $row['total_score'] = 0;
            $has_fail = true; // mark that there is at least one fail
        } else {
            $row['display_grade'] = $row['grade'];
            $grand_total += $row['total_score'];
        }
        $results[] = $row;
    }

    // Overall summary
    if ($has_fail) {
        $grand_total = 0;
        $percentage = 0;
        $sum_grade = 'NG';
    } else {
        $percentage = $max_total_marks > 0 ? ($grand_total / $max_total_marks) * 100 : 0;
        if ($percentage >= 80) $sum_grade = "A+";
        elseif ($percentage >= 70) $sum_grade = "A";
        elseif ($percentage >= 60) $sum_grade = "B+";
        elseif ($percentage >= 50) $sum_grade = "B";
        elseif ($percentage >= 40) $sum_grade = "C";
        else $sum_grade = "F";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #6bed70ff; margin: 0; padding: 0; }
        .container { width: 85%; margin: 40px auto; background: #fff; border-radius: 12px; padding: 30px; box-shadow: 0px 4px 10px rgba(0,0,0,0.1); position: relative; }
        h2 { color: #333; }
        form { margin-top: 20px; }
        select { padding: 8px 10px; border-radius: 6px; border: 1px solid #ccc; margin-right: 10px; }
        button { padding: 8px 15px; background-color: #007bff; color: white; border: none; border-radius: 6px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        table { margin-top: 30px; border-collapse: collapse; width: 100%; }
        table, th, td { border: 1px solid #ccc; text-align: center; padding: 10px; }
        th { background-color: #f2f2f2; }
        .total { text-align: right; font-weight: bold; margin-top: 15px; }
        .print-btn { margin-top: 20px; padding: 10px 20px; background: #28a745; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        .print-btn:hover { background: #218838; }
        .logout-btn { position: absolute; top: 20px; right: 30px; padding: 8px 15px; background: #dc3545; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        .logout-btn:hover { background: #c82333; }
        .fail { background-color: #ffcccc; }
        @media print {
            body { background: #fff; }
            .container { box-shadow: none; border-radius: 0; width: 100%; padding: 0; }
            .print-btn, form, .logout-btn { display: none; }
        }
    </style>
    <script>
        function printResults() {
            var printContents = document.getElementById('results-section').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
        }
    </script>
</head>
<body>
<div class="container">
    <h2>Hi! <?= htmlspecialchars($student_name); ?></h2>
    <button class="logout-btn" onclick="window.location='?logout=true'">Logout</button>

    <p><strong>Class:</strong> <?= htmlspecialchars($student_class); ?> | 
       <strong>Faculty:</strong> <?= htmlspecialchars($student_faculty); ?></p>

    <form method="POST">
        <label for="exam_id">Select Term:</label>
        <select name="exam_id" id="exam_id" required>
            <option value="">-- Select Exam --</option>
            <?php foreach ($exams as $exam): ?>
                <option value="<?= $exam['id']; ?>" <?= (isset($exam_id) && $exam_id == $exam['id']) ? 'selected' : ''; ?>><?= htmlspecialchars($exam['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="search">Search</button>
    </form>

    <?php if (isset($_POST['search'])): ?>
        <div id="results-section">
        <?php if (!empty($results)) : ?>
            <h3 style="margin-top:25px;">Exam Results</h3>
            
            <p><strong>Student Name:</strong> <?= htmlspecialchars($student_name); ?> | 
               <strong>Class:</strong> <?= htmlspecialchars($student_class); ?> | 
               <strong>Faculty:</strong> <?= htmlspecialchars($student_faculty); ?> | 
               <strong>Exam Term:</strong> <?= htmlspecialchars($selected_exam_name); ?></p>
            
            <table>
                <thead>
                    <tr>
                        <th>SN</th>
                        <th>Subject</th>
                        <th>Full Marks</th>
                        <th>Theory (FM)</th>
                        <th>Practical (FM)</th>
                        <th>Obtained Theory</th>
                        <th>Obtained Practical</th>
                        <th>Total</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sn = 1; ?>
                    <?php foreach ($results as $r): ?>
                    <tr class="<?= ($r['display_grade'] === 'NG') ? 'fail' : ''; ?>">
                        <td><?= $sn++; ?></td>
                        <td><?= htmlspecialchars($r['subject']); ?></td>
                        <td><?= $r['full_marks']; ?></td>
                        <td><?= $r['theory_full']; ?></td>
                        <td><?= $r['practical_full']; ?></td>
                        <td><?= $r['theory_score']; ?></td>
                        <td><?= $r['practical_score']; ?></td>
                        <td><?= $r['total_score']; ?></td>
                        <td><?= htmlspecialchars($r['display_grade']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total">
                Grand Total: <?= $grand_total; ?> / <?= $max_total_marks; ?> <br>
                Percentage: <?= number_format($percentage, 2); ?>% <br>
                Overall Grade: <?= $sum_grade; ?>
            </div>
        <?php else: ?>
            <p style="margin-top:25px; color:red; font-weight:bold;">⚠️ No marks have been assigned for this exam yet.</p>
        <?php endif; ?>
        </div>

        <?php if (!empty($results)): ?>
            <button class="print-btn" onclick="printResults()">🖨️ Print Result</button>
        <?php endif; ?>
    <?php endif; ?>

</div>
</body>
</html>
