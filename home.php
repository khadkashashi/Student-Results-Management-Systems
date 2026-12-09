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

// 🔹 Count Male / Female students
$maleCount   = $conn->query("SELECT COUNT(*) as total FROM students WHERE gender='Male'")->fetch_assoc()['total'];
$femaleCount = $conn->query("SELECT COUNT(*) as total FROM students WHERE gender='Female'")->fetch_assoc()['total'];

// 🔹 Define all faculties (fixed list)
$allFaculties = ["Science", "Management", "Hotel Management", "Education Science"];

// 🔹 Count students by Faculty
$facultyCounts = [];
$totalFacultyStudents = 0;
foreach ($allFaculties as $faculty) {
    $res = $conn->query("SELECT COUNT(*) as total FROM students WHERE faculty='$faculty'");
    $count = $res->fetch_assoc()['total'];
    $facultyCounts[$faculty] = $count;
    $totalFacultyStudents += $count;
}

$totalGenderStudents = $maleCount + $femaleCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Home - Admin Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .dashboard-container {
      display: flex;
      gap: 30px;
      margin-top: 20px;
      flex-wrap: wrap;
    }
    .chart-box {
      flex: 1;
      min-width: 350px;
      padding: 20px;
      border: 1px solid #ddd;
      border-radius: 10px;
      background: #fff;
      box-shadow: 0px 3px 8px rgba(0,0,0,0.1);
      text-align: center;
    }
    .total-info {
      margin-top: 15px;
      font-weight: bold;
      color: #333;
    }
  </style>
</head>
<body>
  <h2>📊 Student Overview</h2>
  
  <div class="dashboard-container">
    <!-- Pie Chart (Gender) -->
    <div class="chart-box">
      <canvas id="genderChart"></canvas>
      <div class="total-info">
        Total Students (by Gender): <?= $totalGenderStudents ?>
      </div>
    </div>

    <!-- Bar Chart (Faculty) -->
    <div class="chart-box">
      <canvas id="facultyChart"></canvas>
      <div class="total-info">
        Total Students (by Faculty): <?= $totalFacultyStudents ?>
      </div>
    </div>
  </div>

  <script>
    // 🔹 Gender Pie Chart
    const genderCtx = document.getElementById('genderChart').getContext('2d');
    new Chart(genderCtx, {
      type: 'pie',
      data: {
        labels: ['Male', 'Female'],
        datasets: [{
          label: 'Students',
          data: [<?= $maleCount ?>, <?= $femaleCount ?>],
          backgroundColor: ['#36A2EB', '#FF6384']
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });

    // 🔹 Faculty Bar Chart
    const facultyCtx = document.getElementById('facultyChart').getContext('2d');
    new Chart(facultyCtx, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_keys($facultyCounts)) ?>,
        datasets: [{
          label: 'Students',
          data: <?= json_encode(array_values($facultyCounts)) ?>,
          backgroundColor: '#4CAF50'
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 }
          }
        }
      }
    });
  </script>
</body>
</html>
