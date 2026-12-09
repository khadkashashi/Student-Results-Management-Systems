<?php
session_start();
include("database.php");

// ----------------------
// Session check
// ----------------------
if (!isset($_SESSION['admin']) && !isset($_SESSION['teacher'])) {
    header("Location: login.php"); // redirect to login if not logged in
    exit();
}

// ----------------------
// Determine role
// ----------------------
$isAdmin = isset($_SESSION['admin']);
$isTeacher = isset($_SESSION['teacher']);
$teacher_id = $isTeacher ? $_SESSION['teacher'] : 0;

// ----------------------
// Get teacher assigned subjects if teacher
// ----------------------
$filterConditions = [];
if ($isTeacher) {
    $assignedSubjects = $conn->query("
        SELECT s.id, s.subject_name, s.class_name, s.faculty
        FROM teacher_subjects ts
        JOIN subjects s ON ts.subject_id = s.id
        WHERE ts.teacher_id = $teacher_id
    ");

    while ($sub = $assignedSubjects->fetch_assoc()) {
        $filterConditions[] = "(ss.class_name='{$sub['class_name']}' AND ss.faculty='{$sub['faculty']}')";
    }
}

$whereTeacher = '';
if (count($filterConditions) > 0) {
    $whereTeacher = ' AND (' . implode(' OR ', $filterConditions) . ')';
}

// ----------------------
// Handle delete (Admin only)
// ----------------------
if ($isAdmin && isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $conn->query("DELETE FROM student_seasons WHERE student_id = $delete_id");
    if ($conn->query("DELETE FROM students WHERE id = $delete_id")) {
        echo "<script>alert('Student deleted successfully'); window.location='viewstudentsbyTeacher.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error deleting student: " . $conn->error . "');</script>";
    }
}

// ----------------------
// Filters & Search
// ----------------------
$filter_class = $_GET['class_filter'] ?? '';
$filter_faculty = $_GET['faculty_filter'] ?? '';
$search = $_GET['search'] ?? '';

// ----------------------
// Current season
// ----------------------
$current_season = $conn->query("SELECT id FROM seasons WHERE is_current = 1 LIMIT 1")->fetch_assoc();
$current_season_id = $current_season ? $current_season['id'] : 0;

// ----------------------
// Build SQL query
// ----------------------
$where = "WHERE ss.season_id = $current_season_id";

// Teacher restrictions
$where .= $whereTeacher;

// Filters
if ($filter_class !== '') $where .= " AND ss.class_name = '".$conn->real_escape_string($filter_class)."'";
if ($filter_faculty !== '') $where .= " AND ss.faculty = '".$conn->real_escape_string($filter_faculty)."'";

// Search
if ($search !== '') {
    $s = $conn->real_escape_string($search);
    $where .= " AND (s.first_name LIKE '%$s%' OR s.middle_name LIKE '%$s%' OR s.last_name LIKE '%$s%' OR s.email LIKE '%$s%')";
}

// ----------------------
// Fetch students
// ----------------------
$sql = "SELECT s.id, s.first_name, s.middle_name, s.last_name, s.dob, s.gender,
               s.mother_name, s.father_name, s.email, s.contact,
               ss.faculty, ss.class_name, ss.symbol_no, se.name AS season_name
        FROM students s
        JOIN student_seasons ss ON s.id = ss.student_id
        JOIN seasons se ON ss.season_id = se.id
        $where
        ORDER BY s.id ASC";

$students = $conn->query($sql);
$total = $students ? $students->num_rows : 0;

// ----------------------
// For filters dropdown
// ----------------------
$classes = $conn->query("SELECT DISTINCT class_name FROM student_seasons ORDER BY class_name");
$faculties = $conn->query("SELECT DISTINCT faculty FROM student_seasons ORDER BY faculty");

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Students</title>
<style>
body { font-family: Arial, sans-serif; background: #f9f9f9; margin: 20px; }
h2 { color: #333; }
table { border-collapse: collapse; width: 100%; margin-top: 20px; background: #fff; }
th, td { padding: 8px; border: 1px solid #ddd; text-align: center; }
th { background: #f2f2f2; }
a { text-decoration: none; padding: 4px 8px; border-radius: 4px; }
a.edit { background: #4CAF50; color: white; }
a.delete { background: #f44336; color: white; }
.filter-box { background: white; padding: 10px; margin-bottom: 20px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
input, select { padding: 5px; margin-right: 10px; }
button { padding: 5px 10px; }
</style>
</head>
<body>
<h2>Registered Students - Current Season</h2>

<div class="filter-box">
    <form method="get">
        <label>Class: 
            <select name="class_filter" onchange="this.form.submit()">
                <option value="">All</option>
                <?php while($row=$classes->fetch_assoc()): ?>
                <option value="<?= $row['class_name'] ?>" <?= $filter_class==$row['class_name']?'selected':'' ?>><?= $row['class_name'] ?></option>
                <?php endwhile; ?>
            </select>
        </label>

        <label>Faculty: 
            <select name="faculty_filter" onchange="this.form.submit()">
                <option value="">All</option>
                <?php while($row=$faculties->fetch_assoc()): ?>
                <option value="<?= $row['faculty'] ?>" <?= $filter_faculty==$row['faculty']?'selected':'' ?>><?= $row['faculty'] ?></option>
                <?php endwhile; ?>
            </select>
        </label>

        <label>Search: 
            <input type="text" name="search" placeholder="Name or Email" value="<?= htmlspecialchars($search) ?>">
        </label>
        <button type="submit">Go</button>
    </form>
</div>

<p><strong>Total Students: <?= $total ?></strong></p>

<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>DOB</th>
<th>Gender</th>
<th>Faculty</th>
<th>Class</th>
<th>Symbol No</th>
<th>Season</th>
<th>Email</th>
<th>Contact</th>

</tr>
</thead>
<tbody>
<?php if($students && $students->num_rows > 0): ?>
<?php while($row = $students->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['first_name'].' '.$row['middle_name'].' '.$row['last_name']) ?></td>
<td><?= $row['dob'] ?></td>
<td><?= $row['gender'] ?></td>
<td><?= $row['faculty'] ?></td>
<td><?= $row['class_name'] ?></td>
<td><?= $row['symbol_no'] ?></td>
<td><?= $row['season_name'] ?></td>
<td><?= $row['email'] ?></td>
<td><?= $row['contact'] ?></td>
<?php if($isAdmin): ?>

<?php endif; ?>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="<?= $isAdmin?11:10 ?>">No students found.</td></tr>
<?php endif; ?>
</tbody>
</table>

<?php $conn->close(); ?>
</body>
</html>
