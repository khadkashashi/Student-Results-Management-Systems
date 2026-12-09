<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
include "database.php"; // DB connection

if (!isset($_GET['id'])) exit("No exam selected.");
$exam_id = intval($_GET['id']);

// Fetch exam details
$exam = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();
if (!$exam) exit("Exam not found.");

// Fetch all classes and faculties
$classes_res = $conn->query("SELECT DISTINCT class_name FROM subjects ORDER BY class_name");
$faculties_res = $conn->query("SELECT DISTINCT faculty FROM subjects ORDER BY faculty");

$classes = [];
$faculties = [];
while ($c = $classes_res->fetch_assoc()) $classes[] = $c['class_name'];
while ($f = $faculties_res->fetch_assoc()) $faculties[] = $f['faculty'];

// Determine selected class & faculty (prefer POST values)
$class_name_get = $_POST['class_name'] ?? $_GET['class_name'] ?? $exam['class_name'];
$faculty_get = $_POST['faculty'] ?? $_GET['faculty'] ?? $exam['faculty'];

// Handle form submission
if (isset($_POST['update_exam'])) {
    $name = trim($_POST['name']);
    $exam_type = trim($_POST['exam_type'] ?? '');
    $class_name = $_POST['class_name'] ?? '';
    $faculty = $_POST['faculty'] ?? '';
    $exam_full = intval($_POST['exam_full_marks'] ?? 0);
    $exam_theory = intval($_POST['exam_theory_marks'] ?? 0);
    $exam_practical = intval($_POST['exam_practical_marks'] ?? 0);

    $subject_ids = $_POST['subject_id'] ?? [];
    $full_marks = $_POST['full_marks'] ?? [];
    $theory_marks = $_POST['theory_marks'] ?? [];
    $practical_marks = $_POST['practical_marks'] ?? [];
    $exam_dates = $_POST['exam_date'] ?? [];

    if ($name && $class_name && $faculty) {
        // Update exams table
        $stmt = $conn->prepare("UPDATE exams SET name=?, exam_type=?, class_name=?, faculty=?, full_marks=?, theory_marks=?, practical_marks=? WHERE id=?");
        $stmt->bind_param("ssssiiii", $name, $exam_type, $class_name, $faculty, $exam_full, $exam_theory, $exam_practical, $exam_id);
        $stmt->execute();

        // Update/insert subjects
        foreach ($subject_ids as $sub_id) {
            $f = intval($full_marks[$sub_id] ?? 0);
            $t = intval($theory_marks[$sub_id] ?? 0);
            $p = intval($practical_marks[$sub_id] ?? 0);
            $d = $exam_dates[$sub_id] ?? '';

            $check = $conn->query("SELECT * FROM exam_subjects WHERE exam_id=$exam_id AND subject_id=$sub_id");
            if ($check->num_rows > 0) {
                $stmt_update = $conn->prepare("UPDATE exam_subjects SET full_marks=?, theory_marks=?, practical_marks=?, exam_date=? WHERE exam_id=? AND subject_id=?");
                $stmt_update->bind_param("iiiisi", $f, $t, $p, $d, $exam_id, $sub_id);
                $stmt_update->execute();
            } else {
                $stmt_insert = $conn->prepare("INSERT INTO exam_subjects (exam_id, subject_id, full_marks, theory_marks, practical_marks, exam_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_insert->bind_param("iiiiis", $exam_id, $sub_id, $f, $t, $p, $d);
                $stmt_insert->execute();
            }
        }

        // Update/insert schedule
        $check_sched = $conn->query("SELECT id FROM exam_schedules WHERE exam_id=$exam_id");
        if ($check_sched->num_rows > 0) {
            $conn->query("UPDATE exam_schedules SET class_name='$class_name', faculty='$faculty' WHERE exam_id=$exam_id");
        } else {
            $conn->query("INSERT INTO exam_schedules (exam_id, class_name, faculty, status, publish_date) VALUES ($exam_id, '$class_name', '$faculty', 'unpublished', CURDATE())");
        }

        $success = "Exam updated successfully!";
        // DO NOT redirect: just show success message
    } else {
        $error = "Please fill all required fields.";
    }
}

// Fetch subjects for form (use POST values if exist)
$subjects = [];
$res = $conn->query("
    SELECT s.id, s.subject_name, s.subject_code,
           COALESCE(es.full_marks, 0) AS full_marks,
           COALESCE(es.theory_marks, 0) AS theory_marks,
           COALESCE(es.practical_marks, 0) AS practical_marks,
           es.exam_date
    FROM subjects s
    LEFT JOIN exam_subjects es ON es.subject_id=s.id AND es.exam_id=$exam_id
    WHERE s.class_name='$class_name_get' AND s.faculty='$faculty_get'
");
while ($r = $res->fetch_assoc()) {
    $id = $r['id'];
    // Preserve user input on failed update
    $r['full_marks'] = $_POST['full_marks'][$id] ?? $r['full_marks'];
    $r['theory_marks'] = $_POST['theory_marks'][$id] ?? $r['theory_marks'];
    $r['practical_marks'] = $_POST['practical_marks'][$id] ?? $r['practical_marks'];
    $r['exam_date'] = $_POST['exam_date'][$id] ?? $r['exam_date'];
    $subjects[] = $r;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Exam</title>
    <style>
        body { font-family: Arial; margin:20px; }
        input, select { padding:5px; margin:5px 0; }
        .btn { padding:6px 12px; border:none; border-radius:5px; cursor:pointer; margin:2px; background:#007bff; color:white; }
        .success { color: green; }
        .error { color: red; }
        table { border-collapse: collapse; width: 100%; margin-top:10px; }
        th, td { border:1px solid #ddd; padding:8px; text-align:center; }
        th { background:#007bff; color:white; }
    </style>
    <script>
        function loadSubjects() {
            const className = document.getElementById('class_name').value;
            const faculty = document.getElementById('faculty').value;
            if(className && faculty){
                // Only reload if user changes dropdown, do NOT trigger on POST submission
                window.location.href = "?id=<?= $exam_id ?>&class_name=" + encodeURIComponent(className) + "&faculty=" + encodeURIComponent(faculty);
            }
        }
    </script>
</head>
<body>
<h2>Edit Exam</h2>
<?php if(!empty($success)) echo "<p class='success'>$success</p>"; ?>
<?php if(!empty($error)) echo "<p class='error'>$error</p>"; ?>

<form method="post">
    <label>Exam Name:</label><br>
    <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? $exam['name']) ?>" required><br>

    <label>Exam Type:</label><br>
    <input type="text" name="exam_type" value="<?= htmlspecialchars($_POST['exam_type'] ?? $exam['exam_type']) ?>"><br>

    <label>Class:</label><br>
    <select name="class_name" id="class_name" onchange="loadSubjects()" required>
        <option value="">Select Class</option>
        <?php foreach($classes as $c): ?>
            <option value="<?= $c ?>" <?= ($class_name_get==$c)?'selected':'' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select><br>

    <label>Faculty:</label><br>
    <select name="faculty" id="faculty" onchange="loadSubjects()" required>
        <option value="">Select Faculty</option>
        <?php foreach($faculties as $f): ?>
            <option value="<?= $f ?>" <?= ($faculty_get==$f)?'selected':'' ?>><?= $f ?></option>
        <?php endforeach; ?>
    </select><br>

    <h3>Total Exam Marks</h3>
    <label>Full Marks:</label><br>
    <input type="number" name="exam_full_marks" value="<?= $_POST['exam_full_marks'] ?? $exam['full_marks'] ?>" required><br>
    <label>Theory Marks:</label><br>
    <input type="number" name="exam_theory_marks" value="<?= $_POST['exam_theory_marks'] ?? $exam['theory_marks'] ?>" required><br>
    <label>Practical Marks:</label><br>
    <input type="number" name="exam_practical_marks" value="<?= $_POST['exam_practical_marks'] ?? $exam['practical_marks'] ?>" required><br>

    <?php if(!empty($subjects)): ?>
        <h3>Subjects & Marks</h3>
        <table>
            <tr>
                <th>Subject</th>
                <th>Code</th>
                <th>Full Marks</th>
                <th>Theory</th>
                <th>Practical</th>
                <th>Exam Date</th>
            </tr>
            <?php foreach($subjects as $sub): ?>
            <tr>
                <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                <td><?= htmlspecialchars($sub['subject_code']) ?></td>
                <td><input type="number" name="full_marks[<?= $sub['id'] ?>]" value="<?= $sub['full_marks'] ?>" required></td>
                <td><input type="number" name="theory_marks[<?= $sub['id'] ?>]" value="<?= $sub['theory_marks'] ?>" required></td>
                <td><input type="number" name="practical_marks[<?= $sub['id'] ?>]" value="<?= $sub['practical_marks'] ?>"></td>
                <td><input type="date" name="exam_date[<?= $sub['id'] ?>]" value="<?= $sub['exam_date'] ?? '' ?>" required></td>
                <input type="hidden" name="subject_id[]" value="<?= $sub['id'] ?>">
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <button type="submit" name="update_exam" class="btn">Update Exam</button>
</form>
</body>
</html>
