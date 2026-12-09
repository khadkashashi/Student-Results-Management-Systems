<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
include("database.php");

// ==========================
// Approve, Reject, Delete Teacher
// ==========================
if (isset($_GET['approve_teacher'])) {
    $id = intval($_GET['approve_teacher']);
    $conn->query("UPDATE teachers SET approved=1 WHERE id=$id");
    echo "<script>alert('Teacher approved successfully!');</script>";
}

if (isset($_GET['reject_teacher'])) {
    $id = intval($_GET['reject_teacher']);
    $conn->query("DELETE FROM teachers WHERE id=$id");
    $conn->query("DELETE FROM teacher_subjects WHERE teacher_id=$id");
    $conn->query("DELETE FROM teacher_subject_class WHERE teacher_id=$id");
    echo "<script>alert('Teacher rejected successfully!');</script>";
}

if (isset($_GET['delete_teacher'])) {
    $id = intval($_GET['delete_teacher']);
    $conn->query("DELETE FROM teacher_subjects WHERE teacher_id=$id");
    $conn->query("DELETE FROM teacher_subject_class WHERE teacher_id=$id");
    $conn->query("DELETE FROM teachers WHERE id=$id");
    echo "<script>alert('Teacher deleted successfully!');</script>";
}

// ==========================
// Remove Assigned Subject
// ==========================
if (isset($_GET['remove_subject'])) {
    $ts_id = intval($_GET['remove_subject']);
    
    // Get teacher_id and subject_id before removing
    $res = $conn->query("SELECT teacher_id, subject_id FROM teacher_subjects WHERE id=$ts_id");
    $data = $res->fetch_assoc();
    $teacher_id = $data['teacher_id'];
    $subject_id = $data['subject_id'];

    $conn->query("DELETE FROM teacher_subjects WHERE id=$ts_id");
    $conn->query("DELETE FROM teacher_subject_class WHERE teacher_id=$teacher_id AND subject_id=$subject_id");
    echo "<script>alert('Assigned subject removed successfully!');</script>";
}

// ==========================
// Assign Subject to Teacher
// ==========================
if (isset($_POST['assign_subject'])) {
    $teacher_id = intval($_POST['teacher_id']);
    $subject_id = intval($_POST['subject_id']);

    // Check if subject is already assigned to another teacher
    $check = $conn->query("
        SELECT id FROM teacher_subjects 
        WHERE subject_id=$subject_id AND teacher_id != $teacher_id
    ");

    if ($check->num_rows > 0) {
        echo "<script>alert('This subject is already assigned to another teacher.');</script>";
    } else {
        // Insert into teacher_subjects
        $conn->query("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES ($teacher_id, $subject_id)");

        // --- Insert into teacher_subject_class ---
        $subRes = $conn->query("SELECT class_name, faculty FROM subjects WHERE id=$subject_id");
        $sub = $subRes->fetch_assoc();
        $class_name = $sub['class_name'];
        $faculty = $sub['faculty'];

        // Avoid duplicates
        $checkClass = $conn->query("
            SELECT id FROM teacher_subject_class 
            WHERE teacher_id=$teacher_id AND subject_id=$subject_id
        ");
        if ($checkClass->num_rows == 0) {
            $conn->query("
                INSERT INTO teacher_subject_class (teacher_id, class_name, faculty, subject_id)
                VALUES ($teacher_id, '{$class_name}', '{$faculty}', $subject_id)
            ");
        }
        echo "<script>alert('Subject assigned successfully and stored in teacher_subject_class!');</script>";
    }
}

// ==========================
// Search Filter
// ==========================
$searchTerm = "";
if (isset($_GET['search'])) {
    $searchTerm = $conn->real_escape_string($_GET['search']);
}

// ==========================
// Fetch Teachers in LIFO order
// ==========================
$sql = "SELECT * FROM teachers";
if ($searchTerm != "") {
    $sql .= " WHERE fname LIKE '%$searchTerm%' OR lname LIKE '%$searchTerm%' OR email LIKE '%$searchTerm%'";
}
$sql .= " ORDER BY id DESC"; // LIFO
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Teachers</title>
    <style>
        /* Basic styling for table and form (same as your original code) */
        body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 20px; }
        h2 { margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; }
        tr:nth-child(even) { background: #f9f9f9; }
        .status-approved { background: #28a745; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px; }
        .status-pending { background: #ffc107; color: #333; padding: 4px 8px; border-radius: 12px; font-size: 12px; }
        a.action { padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 13px; }
        a.delete { background: #dc3545; color: white; }
        a.approve { background: #007bff; color: white; }
        a.reject { background: #6c757d; color: white; }
        .subject-block { border: 1px solid #e1e4e8; background: #f8f9fa; border-radius: 6px; padding: 6px 10px; margin-bottom: 4px; }
        .subject-block span { font-weight: bold; color: #007bff; }
        .subject-block a { background: #dc3545; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 12px; text-decoration: none; margin-left: 6px; }
        form { margin: 0; }
        select { padding: 5px; font-size: 14px; }
        button { padding: 5px 10px; background: #17a2b8; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #138496; }
    </style>
</head>
<body>

<h2>Manage Teachers</h2>

<form method='GET' style='margin-bottom:15px;'>
    <input type='text' name='search' placeholder='Search by name or email' value='<?php echo htmlspecialchars($searchTerm); ?>'>
    <button type='submit'>Search</button>
</form>

<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Status / Action</th>
    <th>Assigned Subjects / Assign</th>
</tr>

<?php while ($row = $result->fetch_assoc()) { ?>
<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo $row['fname']." ".$row['lname']; ?></td>
    <td><?php echo $row['email']; ?></td>
    <td>
        <?php if (!$row['approved']) { ?>
            <span class="status-pending">⏳ Pending</span><br>
            <a href='manageUsers.php?approve_teacher=<?php echo $row['id']; ?>'>Approve</a> | 
            <a href='manageUsers.php?reject_teacher=<?php echo $row['id']; ?>' onclick='return confirm("Reject this teacher?")'>Reject</a>
        <?php } else { ?>
            <span class="status-approved">✅ Approved</span>
        <?php } ?>
        <br><a href='manageUsers.php?delete_teacher=<?php echo $row['id']; ?>' onclick='return confirm("Delete this teacher and their assigned subjects?")'>Delete Teacher</a>
    </td>
    <td>
        <?php
        $subRes = $conn->query("
            SELECT ts.id as ts_id, s.subject_name, s.subject_code, s.class_name, s.faculty 
            FROM teacher_subjects ts 
            JOIN subjects s ON ts.subject_id = s.id 
            WHERE ts.teacher_id = {$row['id']}
            ORDER BY s.class_name, s.faculty, s.subject_name
        ");
        if ($subRes->num_rows == 0) {
            echo "<i>No subjects assigned</i>";
        } else {
            while ($sub = $subRes->fetch_assoc()) {
                echo "<div class='subject-block'>
                        <span>{$sub['class_name']} - {$sub['faculty']}: {$sub['subject_name']} ({$sub['subject_code']})</span>
                        <a href='manageUsers.php?remove_subject={$sub['ts_id']}' onclick='return confirm(\"Remove this subject?\")'>Remove</a>
                      </div>";
            }
        }
        ?>
        <form method='POST' style='margin-top:8px;'>
            <input type='hidden' name='teacher_id' value='<?php echo $row['id']; ?>'>
            <select name='subject_id' required>
                <option value="">-- Select Subject --</option>
                <?php
                $subDropdown = $conn->query("SELECT * FROM subjects ORDER BY class_name, faculty, subject_name");
                while ($sub = $subDropdown->fetch_assoc()) {
                    $checkAssigned = $conn->query("
                        SELECT ts.id FROM teacher_subjects ts
                        WHERE ts.subject_id = {$sub['id']} AND ts.teacher_id != {$row['id']}
                    ");
                    $disabled = ($checkAssigned->num_rows > 0) ? "disabled" : "";
                    $note = ($disabled) ? " (Assigned)" : "";
                    echo "<option value='{$sub['id']}' $disabled>{$sub['subject_name']} ({$sub['class_name']} - {$sub['faculty']})$note</option>";
                }
                ?>
            </select>
            <button type='submit' name='assign_subject'>Assign</button>
        </form>
    </td>
</tr>
<?php } ?>
</table>

</body>
</html>
