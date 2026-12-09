<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
include "database.php"; // DB connection


// --- Filters & Search ---
$filter_class = $_GET['class'] ?? '';
$filter_faculty = $_GET['faculty'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE conditions
$where = "WHERE 1";

if ($filter_class !== '') $where .= " AND e.class_name = '".$conn->real_escape_string($filter_class)."'";

if ($filter_faculty !== '') $where .= " AND e.faculty='".$conn->real_escape_string($filter_faculty)."'";

if ($search !== '') $where .= " AND e.name LIKE '%".$conn->real_escape_string($search)."%'";

// ✅ Fetch exams using exam table marks directly
$query = "SELECT e.*, c.name AS class_name
          FROM exams e
          JOIN classes c ON e.class_name = c.name
          $where
          ORDER BY e.created_at DESC";

$result = mysqli_query($conn, $query);

// Dropdowns
$classes = $conn->query("SELECT DISTINCT name FROM classes ORDER BY name");
$faculties = $conn->query("SELECT DISTINCT faculty FROM subjects ORDER BY faculty");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Exams</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; margin: 20px; }
        h2 { text-align: center; margin-bottom: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .btn-create { background: #28a745; color: white; padding: 8px 14px; text-decoration: none; border-radius: 6px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 3px 8px rgba(0,0,0,0.1); margin-bottom: 20px;}
        th, td { padding: 10px; text-align: center; border: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .btn { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; margin: 2px; }
        .view { background: #17a2b8; color: white; }
        .edit { background: #ffc107; color: black; }
        .delete { background: #dc3545; color: white; }
        .filter-box { background: white; padding: 10px; margin-bottom: 20px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
    </style>
    <script>
        function viewRoutine(examId) {
            const xhr = new XMLHttpRequest();
            xhr.open("GET", "viewRoutine.php?exam_id=" + examId, true);
            xhr.onload = function() {
                if(this.status === 200){
                    const container = document.getElementById("routineContainer");
                    container.innerHTML = this.responseText;
                    container.scrollIntoView({behavior:"smooth"});
                }
            };
            xhr.send();
        }
    </script>
</head>
<body>

<h2>📅 Exam Schedule</h2>

<div class="top-bar">
    <form method="get" class="filter-box">
        <label>Class:
            <select name="class" onchange="this.form.submit()">
                <option value="">All</option>
                <?php while($row=$classes->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($row['name']) ?>" <?= $filter_class==$row['name']?'selected':'' ?>>
                        <?= htmlspecialchars($row['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>
        <label>Faculty:
            <select name="faculty" onchange="this.form.submit()">
                <option value="">All</option>
                <?php while($row=$faculties->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($row['faculty']) ?>" <?= $filter_faculty==$row['faculty']?'selected':'' ?>>
                        <?= htmlspecialchars($row['faculty']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>
        <label>Search:
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Exam name...">
        </label>
        <button type="submit">Go</button>
    </form>
    <a href="createExam.php" class="btn-create">➕ Create Exam</a>
</div>

<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Class</th>
        <th>Faculty</th>
        <th>Exam Type</th>
        <th>Full Marks</th>
        <th>Theory Marks</th>
        <th>Practical Marks</th>
        <th>Actions</th>
    </tr>
    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?= $row['id']; ?></td>
                <td><?= htmlspecialchars($row['name']); ?></td>
                <td><?= htmlspecialchars($row['class_name']); ?></td>
                <td><?= htmlspecialchars($row['faculty']); ?></td>
                <td><?= htmlspecialchars($row['exam_type']); ?></td>
                <td><?= $row['full_marks']; ?></td>
                <td><?= $row['theory_marks']; ?></td>
                <td><?= $row['practical_marks']; ?></td>
                <td>
                    <button class="btn view" onclick="viewRoutine(<?= $row['id']; ?>)">View</button>
                    <a class="btn edit" href="editExam.php?id=<?= $row['id']; ?>">Edit</a>
                    <a class="btn delete" href="deleteExam.php?id=<?= $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this exam?')">Delete</a>
                </td>
            </tr>
        <?php } ?>
    <?php else: ?>
        <tr><td colspan="9">No exams found.</td></tr>
    <?php endif; ?>
</table>

<div id="routineContainer"></div>

</body>
</html>
