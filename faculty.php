<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "studentresult");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
require 'vendor/autoload.php'; // PhpSpreadsheet
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Get filter values
$class = isset($_GET['class']) ? $_GET['class'] : '';
$faculty = isset($_GET['faculty']) ? $_GET['faculty'] : '';

// Build query
$sql = "SELECT first_name, last_name, symbol_no, class_name, faculty, email, subjects 
        FROM students WHERE 1";

if ($class != '') {
    $sql .= " AND class_name = '" . $conn->real_escape_string($class) . "'";
}
if ($faculty != '') {
    $sql .= " AND faculty = '" . $conn->real_escape_string($faculty) . "'";
}

$result = $conn->query($sql);
$total_students = $result ? $result->num_rows : 0;

// Export to Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'Name');
    $sheet->setCellValue('B1', 'Roll No');
    $sheet->setCellValue('C1', 'Subjects');
    $sheet->setCellValue('D1', 'Class');
    $sheet->setCellValue('E1', 'Faculty');
    $sheet->setCellValue('F1', 'Email');

    $rowIndex = 2;
    $result->data_seek(0); // rewind result set
    while ($row = $result->fetch_assoc()) {
        $sheet->setCellValue('A' . $rowIndex, $row['first_name'] . " " . $row['last_name']);
        $sheet->setCellValue('B' . $rowIndex, $row['symbol_no']);
        $sheet->setCellValue('C' . $rowIndex, $row['subjects']);
        $sheet->setCellValue('D' . $rowIndex, $row['class_name']);
        $sheet->setCellValue('E' . $rowIndex, $row['faculty']);
        $sheet->setCellValue('F' . $rowIndex, $row['email']);
        $rowIndex++;
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="students.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Faculty Students</title>
  <style>
    body { font-family: Arial, sans-serif; padding:20px; }
    select, button, input { padding:6px; margin:5px; }
    table { border-collapse: collapse; width: 100%; margin-top:15px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #28a745; color: white; }
    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 15px;
    }
    .search-box {
        margin-right: 10px;
    }
  </style>
  <script>
    function searchTable() {
      var input = document.getElementById("searchInput").value.toLowerCase();
      var rows = document.querySelectorAll("#studentsTable tbody tr");
      rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(input) ? "" : "none";
      });
    }
  </script>
</head>
<body>
  <h2>Filter Students by Class and Faculty</h2>
  
  <form method="GET" style="display:inline;">
    <label>Class:</label>
    <select name="class">
      <option value="">--Select Class--</option>
      <option value="11" <?= $class=='11'?'selected':''; ?>>Class 11</option>
      <option value="12" <?= $class=='12'?'selected':''; ?>>Class 12</option>
    </select>

    <label>Faculty:</label>
    <select name="faculty">
      <option value="">--Select Faculty--</option>
      <option value="Science" <?= $faculty=='Science'?'selected':''; ?>>Science</option>
      <option value="Management" <?= $faculty=='Management'?'selected':''; ?>>Management</option>
      <option value="Hotel Management" <?= $faculty=='Hotel Management'?'selected':''; ?>>Hotel Management</option>
      <option value="Education Science" <?= $faculty=='Education Science'?'selected':''; ?>>Education Science</option>
    </select>

    <button type="submit">Filter</button>
  </form>

  <!-- Export Button -->
  <form method="GET" style="display:inline;">
    <input type="hidden" name="class" value="<?= htmlspecialchars($class) ?>">
    <input type="hidden" name="faculty" value="<?= htmlspecialchars($faculty) ?>">
    <button type="submit" name="export" value="excel">Export to Excel</button>
  </form>

  <div class="table-header">
      <div><strong>Total Students: <?= $total_students; ?></strong></div>
      <div class="search-box">
          <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Search by name, roll, subject...">
      </div>
  </div>

  <?php if ($result && $result->num_rows > 0): ?>
    <table id="studentsTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Roll No</th>
          <th>Subjects</th>
          <th>Class</th>
          <th>Faculty</th>
          <th>Email</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?></td>
          <td><?= htmlspecialchars($row['symbol_no']); ?></td>
          <td><?= htmlspecialchars($row['subjects']); ?></td>
          <td><?= htmlspecialchars($row['class_name']); ?></td>
          <td><?= htmlspecialchars($row['faculty']); ?></td>
          <td><?= htmlspecialchars($row['email']); ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  <?php elseif($class!='' || $faculty!=''): ?>
    <p>No students found for selected filters.</p>
  <?php endif; ?>

</body>
</html>
