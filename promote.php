<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: adminLogin.php");
    exit();
}

require 'database.php';

// --- Get current season ---
$current_season = $conn->query("SELECT id, name FROM seasons WHERE is_current=1 LIMIT 1")->fetch_assoc();
if(!$current_season) die("No current season set.");
$current_season_id = $current_season['id'];

// --- Get previous season ---
$previous_season = $conn->query("SELECT id, name FROM seasons WHERE id < $current_season_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
if(!$previous_season) die("No previous season found for promotion.");
$previous_season_id = $previous_season['id'];

// --- Get students eligible for promotion (Class 11 → Class 12) ---
$sql = "SELECT ss.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.gender, ss.faculty, ss.class_name, ss.symbol_no, ss.section
        FROM student_seasons ss
        JOIN students s ON ss.student_id = s.id
        WHERE ss.season_id=? 
          AND ss.class_name='11'
          AND NOT EXISTS (
              SELECT 1 FROM student_seasons ss2
              WHERE ss2.student_id = ss.student_id
                AND ss2.season_id = ?
          )
        ORDER BY s.first_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $previous_season_id, $current_season_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Promote Students</title>
<style>
body { font-family: Arial, sans-serif; margin:20px; }
h2 { color:#333; margin-bottom:20px; }
table { border-collapse: collapse; width:100%; margin-top:20px;}
th, td { border:1px solid #ccc; padding:8px; text-align:center;}
th { background:#f0f0f0; }
button { padding:8px 16px; margin-top:15px; cursor:pointer; }
</style>
</head>
<body>
<h2>Promote Students (<?= htmlspecialchars($previous_season['name']) ?> → <?= htmlspecialchars($current_season['name']) ?>)</h2>

<form method="post" action="promote_action.php">
<table>
<tr>
    <th><input type="checkbox" id="select_all"></th>
    <th>Name</th>
    <th>Symbol No</th>
    <th>Email</th>
    <th>Gender</th>
    <th>Faculty</th>
    <th>Class</th>
    <th>Section</th>
</tr>

<?php while($r = $result->fetch_assoc()): ?>
<tr>
    <td>
        <input type="checkbox" name="students[<?= $r['student_id'] ?>][selected]" value="1">
        <input type="hidden" name="students[<?= $r['student_id'] ?>][faculty]" value="<?= htmlspecialchars($r['faculty']) ?>">
        <input type="hidden" name="students[<?= $r['student_id'] ?>][symbol_no]" value="<?= htmlspecialchars($r['symbol_no']) ?>">
        <input type="hidden" name="students[<?= $r['student_id'] ?>][section]" value="<?= htmlspecialchars($r['section']) ?>">
    </td>
    <td><?= htmlspecialchars($r['first_name'].' '.$r['middle_name'].' '.$r['last_name']) ?></td>
    <td><?= htmlspecialchars($r['symbol_no']) ?></td>
    <td><?= htmlspecialchars($r['email']) ?></td>
    <td><?= htmlspecialchars($r['gender']) ?></td>
    <td><?= htmlspecialchars($r['faculty']) ?></td>
    <td><?= htmlspecialchars($r['class_name']) ?></td>
    <td><?= htmlspecialchars($r['section']) ?></td>
</tr>
<?php endwhile; ?>
</table>

<button type="submit" onclick="return confirm('Promote selected students to Class 12?')">Promote Selected</button>
</form>

<script>
document.getElementById('select_all').onclick = function(){
    document.querySelectorAll("input[name^='students']").forEach(cb => cb.checked = this.checked);
};
</script>
</body>
</html>
