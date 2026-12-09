<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "studentresult");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- Handle delete student ---
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $conn->query("DELETE FROM students WHERE id = $delete_id");
    $conn->query("DELETE FROM student_seasons WHERE student_id = $delete_id");
    echo "<script>alert('Student deleted successfully'); window.location='viewStudents.php';</script>";
    exit();
}

// --- Filters ---
$filter_class   = $_GET['class_filter'] ?? '';
$filter_faculty = $_GET['faculty_filter'] ?? '';
$filter_session = $_GET['session_filter'] ?? '';

$where = "WHERE 1=1 ";
if ($filter_class !== '')   $where .= " AND ss.class_name = '".$conn->real_escape_string($filter_class)."'";
if ($filter_faculty !== '') $where .= " AND ss.faculty = '".$conn->real_escape_string($filter_faculty)."'";
if ($filter_session !== '') $where .= " AND ss.season_id = ".intval($filter_session);

// --- Fetch students with session ---
$sql = "SELECT s.id, s.first_name, s.middle_name, s.last_name, s.dob, s.gender, 
               s.mother_name, s.father_name, s.email, s.contact,
               ss.faculty, ss.class_name, ss.symbol_no, se.name AS session_name
        FROM students s
        JOIN student_seasons ss ON s.id = ss.student_id
        JOIN seasons se ON ss.season_id = se.id
        $where
        ORDER BY ss.season_id DESC, s.id ASC";
$students = $conn->query($sql);

// --- Total count ---
$total = $students->num_rows;

// --- For filters ---
$classes   = $conn->query("SELECT DISTINCT class_name FROM student_seasons ORDER BY class_name");
$faculties = $conn->query("SELECT DISTINCT faculty FROM student_seasons ORDER BY faculty");
$sessions  = $conn->query("SELECT id, name FROM seasons ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Registered Students</title>
<style>
body { font-family: Arial, sans-serif; background: #f9f9f9; margin: 20px; }
h2 { color: #333; }
table { border-collapse: collapse; width: 100%; margin-top: 20px; background: #fff; }
th, td { padding: 8px; border: 1px solid #ddd; text-align: center; }
th { background: #f2f2f2; }
a { text-decoration: none; padding: 4px 8px; border-radius: 4px; }
a.delete { background: #f44336; color: white; }
.filter-box { background: white; padding: 10px; margin-bottom: 20px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
</style>
</head>
<body>
<h2>Registered Students</h2>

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

        <label>Session: 
            <select name="session_filter" onchange="this.form.submit()">
                <option value="">All</option>
                <?php while($row=$sessions->fetch_assoc()): ?>
                <option value="<?= $row['id'] ?>" <?= $filter_session==$row['id']?'selected':'' ?>><?= $row['name'] ?></option>
                <?php endwhile; ?>
            </select>
        </label>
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
<th>Session</th>
<th>Email</th>
<th>Contact</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row = $students->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['first_name'].' '.$row['middle_name'].' '.$row['last_name']) ?></td>
<td><?= $row['dob'] ?></td>
<td><?= $row['gender'] ?></td>
<td><?= $row['faculty'] ?></td>
<td><?= $row['class_name'] ?></td>
<td><?= $row['symbol_no'] ?></td>
<td><?= $row['session_name'] ?></td>
<td><?= $row['email'] ?></td>
<td><?= $row['contact'] ?></td>
<td>
    <a class="delete" href="viewStudents.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this student?')">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</body>
</html>
<?php $conn->close(); ?>
