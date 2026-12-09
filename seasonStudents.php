<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}
require 'database.php';

// --- Get current season ---
$current_season = $conn->query("SELECT id, name FROM seasons WHERE is_current=1 LIMIT 1")->fetch_assoc();
if (!$current_season) die("No current season set.");
$current_season_id = $current_season['id'];

// --- Handle Excel export ---
if(isset($_GET['export']) && $_GET['export']=='excel'){
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=season_students.xls");
}

// --- Get filters & search ---
$selected_faculty = $_GET['faculty'] ?? '';
$selected_class = $_GET['class'] ?? '';
$search = $_GET['search'] ?? '';

// --- Get faculty and class lists ---
$faculties = $conn->query("SELECT DISTINCT faculty FROM student_seasons ORDER BY faculty");
$classes = $conn->query("SELECT DISTINCT class_name FROM student_seasons ORDER BY class_name");

// --- Build main query ---
$sql = "SELECT ss.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.gender, ss.faculty, ss.class_name, ss.symbol_no, ss.season_id
        FROM student_seasons ss
        JOIN students s ON ss.student_id = s.id
        WHERE 1=1";
$params = [];
$types = "";

// Filters
if ($selected_faculty) { $sql .= " AND ss.faculty=?"; $params[] = $selected_faculty; $types.="s"; }
if ($selected_class) { $sql .= " AND ss.class_name=?"; $params[] = $selected_class; $types.="s"; }
if ($search) { 
    $sql .= " AND (s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ? OR ss.symbol_no LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param,$search_param,$search_param,$search_param]);
    $types .= "ssss";
}

$sql .= " ORDER BY ss.season_id DESC, ss.class_name ASC, s.first_name";

$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare failed: ".$conn->error);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Session Students</title>
<style>
body { font-family: Arial,sans-serif; margin:20px; background:#f9f9f9;}
h2 { color:#333; margin-bottom:20px;}
form { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:20px;}
form label { display:flex; flex-direction:column; font-size:0.9em;}
form select, form input[type="text"], form button { padding:6px 10px; border-radius:4px; border:1px solid #ccc; font-size:0.9em;}
form button { background:#007BFF; color:#fff; border:none; cursor:pointer;}
form button:hover{ background:#0056b3;}
table { border-collapse: collapse; width:100%; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
th,td{ border-bottom:1px solid #ddd; padding:10px; text-align:center;}
th{ background:#007BFF; color:#fff;}
tr:hover{ background:#f1f1f1;}
.badge{ padding:3px 8px; border-radius:12px; color:#fff; font-weight:bold;}
.active{ background:green;}
.graduated{ background:blue;}
.drop{ background:red;}
</style>
</head>
<body>
<h2>Session Students (Current: <?= htmlspecialchars($current_season['name']) ?>)</h2>

<form method="get">
    <label>Class:
        <select name="class">
            <option value="">All</option>
            <?php while($row=$classes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($row['class_name']) ?>" <?= ($selected_class==$row['class_name'])?'selected':'' ?>><?= htmlspecialchars($row['class_name']) ?></option>
            <?php endwhile; ?>
        </select>
    </label>

    <label>Faculty:
        <select name="faculty">
            <option value="">All</option>
            <?php while($row=$faculties->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($row['faculty']) ?>" <?= ($selected_faculty==$row['faculty'])?'selected':'' ?>><?= htmlspecialchars($row['faculty']) ?></option>
            <?php endwhile; ?>
        </select>
    </label>

    <label>Search:
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or Roll No">
    </label>

    <button type="submit">Filter</button>
    <button type="submit" name="export" value="excel">Export to Excel</button>
</form>

<table>
<tr>
    <th>Name</th>
    <th>Symbol No</th>
    <th>Email</th>
    <th>Gender</th>
    <th>Faculty</th>
    <th>Class</th>
    <th>Status</th>
</tr>

<?php while($r=$result->fetch_assoc()):
    $student_id = $r['student_id'];
    $current_class = $r['class_name'];
    $season_id = $r['season_id'];

    // --- Correct Status Logic ---
    if($season_id == $current_season_id) {
        $status = "Active";
    } else {
        // Check if student has record in current season
        $check_current = $conn->prepare("SELECT id FROM student_seasons WHERE student_id=? AND season_id=? LIMIT 1");
        $check_current->bind_param("ii", $student_id, $current_season_id);
        $check_current->execute();
        $has_current = $check_current->get_result()->num_rows;
        $check_current->close();

        if($has_current) {
            $status = "Active";
        } else {
            if($current_class=='12') $status="Graduated";
            else $status="Drop";
        }
    }

    $badge_class = strtolower($status);
?>
<tr>
    <td><?= htmlspecialchars($r['first_name'].' '.$r['middle_name'].' '.$r['last_name']) ?></td>
    <td><?= htmlspecialchars($r['symbol_no']) ?></td>
    <td><?= htmlspecialchars($r['email']) ?></td>
    <td><?= htmlspecialchars($r['gender']) ?></td>
    <td><?= htmlspecialchars($r['faculty']) ?></td>
    <td><?= htmlspecialchars($r['class_name']) ?></td>
    <td><span class="badge <?= $badge_class ?>"><?= $status ?></span></td>
</tr>
<?php endwhile; ?>
</table>
</body>
</html>
