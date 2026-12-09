<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "studentresult");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$class = isset($_GET['class']) ? $_GET['class'] : '11';
$faculty = isset($_GET['faculty']) ? $_GET['faculty'] : '';

$sql = "SELECT * FROM subjects WHERE class_name = ?";
$params = [$class];

if ($faculty !== '') {
    $sql .= " AND faculty = ?";
    $params[] = $faculty;
}

$stmt = $conn->prepare($sql);
if (count($params) == 2) {
    $stmt->bind_param("ss", $params[0], $params[1]);
} else {
    $stmt->bind_param("s", $params[0]);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Subjects</title>
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: center; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>

<h2>Subjects for Class <?php echo $class; ?></h2>

<form method="get" action="">
    <input type="hidden" name="class" value="<?php echo $class; ?>">
    <label for="faculty">Select Faculty:</label>
    <select name="faculty" id="faculty" onchange="this.form.submit()">
        <option value="">-- All Faculties --</option>
        <option value="Science" <?php if($faculty=="Science") echo "selected"; ?>>Science</option>
        <option value="Management" <?php if($faculty=="Management") echo "selected"; ?>>Management</option>
        <option value="Hotel Management" <?php if($faculty=="Hotel Management") echo "selected"; ?>>Hotel Management</option>
        <option value="Education" <?php if($faculty=="Education") echo "selected"; ?>>Education</option>
    </select>
</form>

<table>
    <tr>
        <th>Subject Name</th>
        <th>Subject Code</th>
        <th>Credit Hour</th>
        <th>Full Mark</th>
        <th>Theory Mark</th> <!-- Added here -->
        <th>Pass Mark</th>
        <th>Practical Mark</th>
    </tr>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['subject_name']; ?></td>
            <td><?php echo $row['subject_code']; ?></td>
            <td><?php echo $row['credit_hour']; ?></td>
            <td><?php echo $row['full_mark']; ?></td>
            <td><?php echo $row['theory_mark']; ?></td> <!-- Added here -->
            <td><?php echo $row['pass_mark']; ?></td>
            <td><?php echo $row['practical_mark']; ?></td>
        </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
