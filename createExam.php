<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
include "database.php"; // DB connection

// Handle form submission
if (isset($_POST['save_exam'])) {
    $name = trim($_POST['name']);
    $exam_type = trim($_POST['exam_type'] ?? '');
    $class_name = $_POST['class_name'] ?? '';
    $faculty = $_POST['faculty'] ?? '';

    // ✅ New: exam total marks
    $exam_full = intval($_POST['exam_full_marks'] ?? 0);
    $exam_theory = intval($_POST['exam_theory_marks'] ?? 0);
    $exam_practical = intval($_POST['exam_practical_marks'] ?? 0);

    $subject_ids = $_POST['subject_id'] ?? [];
    $full_marks = $_POST['full_marks'] ?? [];
    $theory_marks = $_POST['theory_marks'] ?? [];
    $practical_marks = $_POST['practical_marks'] ?? [];
    $exam_dates = $_POST['exam_date'] ?? [];

    if ($name && $class_name && $faculty) {

        // ✅ Insert exam with total marks
        $stmt = $conn->prepare("INSERT INTO `exams` 
            (name, exam_type, class_name, faculty, full_marks, theory_marks, practical_marks, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssiii", $name, $exam_type, $class_name, $faculty, $exam_full, $exam_theory, $exam_practical);
        $stmt->execute();
        $exam_id = $stmt->insert_id;

        // Insert subjects
        if (!empty($subject_ids)) {
            $stmt_sub = $conn->prepare("INSERT INTO `exam_subjects` 
                (exam_id, subject_id, full_marks, theory_marks, practical_marks, exam_date) 
                VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($subject_ids as $sub_id) {
                $f = intval($full_marks[$sub_id] ?? 0);
                $t = intval($theory_marks[$sub_id] ?? 0);
                $p = intval($practical_marks[$sub_id] ?? 0);
                $d = $exam_dates[$sub_id] ?? '';
                $stmt_sub->bind_param("iiiiis", $exam_id, $sub_id, $f, $t, $p, $d);
                $stmt_sub->execute();
            }
        }

        // Insert into exam_schedules
        $stmt_sched = $conn->prepare("INSERT INTO `exam_schedules` 
            (exam_id, class_name, faculty, status, publish_date) 
            VALUES (?, ?, ?, 'unpublished', CURDATE())");
        $stmt_sched->bind_param("iss", $exam_id, $class_name, $faculty);
        $stmt_sched->execute();

        $success = "Exam created successfully!";
    } else {
        $error = "Please fill all required fields.";
    }
}

// Fetch classes and faculties for dropdown
$classes = $conn->query("SELECT DISTINCT class_name FROM subjects ORDER BY class_name");
$faculties = $conn->query("SELECT DISTINCT faculty FROM subjects ORDER BY faculty");

// Load subjects if class & faculty are selected
$subjects = [];
if (isset($_GET['class_name'], $_GET['faculty'])) {
    $class_name_get = $conn->real_escape_string($_GET['class_name']);
    $faculty_get = $conn->real_escape_string($_GET['faculty']);
    $res = $conn->query("SELECT id, subject_name, subject_code FROM subjects 
                         WHERE class_name='$class_name_get' AND faculty='$faculty_get'");
    while ($r = $res->fetch_assoc()) {
        $subjects[] = $r;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Exam</title>
    <style>
        body { font-family: Arial; margin:20px; }
        input, select { padding:5px; margin:5px 0; }
        .btn { padding:6px 12px; border:none; border-radius:5px; cursor:pointer; margin:2px; }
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
            if (className && faculty) {
                window.location.href = "?class_name=" + encodeURIComponent(className) + "&faculty=" + encodeURIComponent(faculty);
            }
        }
    </script>
</head>
<body>

<h2>Create Exam</h2>
<?php if(!empty($success)) echo "<p class='success'>$success</p>"; ?>
<?php if(!empty($error)) echo "<p class='error'>$error</p>"; ?>

<form method="post">
    <label>Exam Name:</label><br>
    <input type="text" name="name" required><br>

    <label>Exam Type:</label><br>
    <input type="text" name="exam_type"><br>

    <label>Class:</label><br>
    <select name="class_name" id="class_name" onchange="loadSubjects()" required>
        <option value="">Select Class</option>
        <?php while($c = $classes->fetch_assoc()): ?>
            <option value="<?= $c['class_name'] ?>" <?= (isset($class_name_get) && $class_name_get==$c['class_name'])?'selected':'' ?>>
                <?= $c['class_name'] ?>
            </option>
        <?php endwhile; ?>
    </select><br>

    <label>Faculty:</label><br>
    <select name="faculty" id="faculty" onchange="loadSubjects()" required>
        <option value="">Select Faculty</option>
        <?php while($f = $faculties->fetch_assoc()): ?>
            <option value="<?= $f['faculty'] ?>" <?= (isset($faculty_get) && $faculty_get==$f['faculty'])?'selected':'' ?>>
                <?= $f['faculty'] ?>
            </option>
        <?php endwhile; ?>
    </select><br>

    <!-- ✅ Exam Total Marks -->
    <h3>Total Exam Marks</h3>
    <label>Full Marks:</label><br>
    <input type="number" name="exam_full_marks" required><br>
    <label>Theory Marks:</label><br>
    <input type="number" name="exam_theory_marks" required><br>
    <label>Practical Marks:</label><br>
    <input type="number" name="exam_practical_marks" required><br>

    <?php if(!empty($subjects)): ?>
        <h3>Subjects & Marks</h3>
        <table>
            <tr>
                <th>Subject</th>
                <th>Subject Code</th>
                <th>Full Marks</th>
                <th>Theory Marks</th>
                <th>Practical Marks</th>
                <th>Exam Date</th>
            </tr>
            <?php foreach($subjects as $sub): ?>
            <tr>
                <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                <td><?= htmlspecialchars($sub['subject_code']) ?></td>
                <td><input type="number" name="full_marks[<?= $sub['id'] ?>]" required></td>
                <td><input type="number" name="theory_marks[<?= $sub['id'] ?>]" required></td>
                <td><input type="number" name="practical_marks[<?= $sub['id'] ?>]"></td>
                <td><input type="date" name="exam_date[<?= $sub['id'] ?>]" required></td>
                <input type="hidden" name="subject_id[]" value="<?= $sub['id'] ?>">
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <button type="submit" name="save_exam" class="btn">Save Exam</button>
</form>

</body>
</html> 