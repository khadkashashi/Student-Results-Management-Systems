<?php
session_start();

// Redirect if teacher is not logged in
if (!isset($_SESSION['teacher'])) {
    header("Location: teacherLogin.php");
    exit();
}

// Include database connection
include 'database.php'; // make sure this file defines $conn

// Get teacher ID from session
$teacher_id = $_SESSION['teacher'];

// Get teacher name from session (optional fallback)
$teacherName = isset($_SESSION['teacher_name']) ? $_SESSION['teacher_name'] : "Teacher";

// Fetch assigned subjects for this teacher
$assignedSubjects = $conn->query("
    SELECT s.id, s.subject_name, s.class_name, s.faculty
    FROM teacher_subjects ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.teacher_id = $teacher_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Dashboard</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: #f5f7fa;
    }
    .sidebar {
      width: 220px;
      background: #065f2e;
      color: white;
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      padding-top: 20px;
      transition: 0.3s;
      z-index: 1000;
    }
    .sidebar h2 { text-align: center; margin-bottom: 20px; }
    .sidebar a { display: block; padding: 12px 20px; color: white; text-decoration: none; transition: 0.3s; }
    .sidebar a:hover { background: #148f52; }
    .submenu { display: none; padding-left: 15px; }
    .toggle-btn {
      position: fixed;
      left: 220px;
      top: 50%;
      transform: translateY(-50%);
      background: #065f2e;
      color: white;
      border-radius: 50%;
      padding: 10px 12px;
      cursor: pointer;
      z-index: 2000;
      transition: 0.3s;
    }
    .main { margin-left: 220px; transition: 0.3s; }
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #48a07f;
      padding: 15px 20px;
      color: white;
      font-size: 18px;
    }
    .topbar a { color: white; text-decoration: none; }
    .welcome { font-size: 26px; margin: 30px 40px 0; font-weight: bold; }
    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      padding: 40px;
    }
    .card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 3px 8px rgba(0,0,0,0.1);
      text-align: center;
    }
    .card h3 { margin: 10px 0; font-size: 20px; }
    .card p { color: #666; margin: 10px 0 20px; }
    .btn {
      display: inline-block;
      padding: 10px 20px;
      border: none;
      border-radius: 8px;
      color: white;
      cursor: pointer;
      font-weight: bold;
      font-size: 14px;
      text-decoration: none;
    }
    .blue { background: #007bff; }
    .green { background: #28a745; }
    .yellow { background: #ffc107; color: black; }
    .cyan { background: #17a2b8; }
    .btn:hover { opacity: 0.85; }
    .sidebar.closed { left: -220px; }
    .sidebar.closed ~ .toggle-btn { left: 10px; }
    .sidebar.closed ~ .main { margin-left: 0; }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <h2>SRMS - Teacher</h2>
    <a onclick="loadContent('home')">🏠 Home</a>
    <a onclick="toggleSubmenu('studentMenu')">👨‍🎓 Students ▼</a>
    <div class="submenu" id="studentMenu">
      <a onclick="loadContent('viewstudentsbyTeacher.php')">👥 View Students</a>
    </div>
    <a onclick="toggleSubmenu('examMenu')">📝 Exams ▼</a>
    <div class="submenu" id="examMenu">
      <a onclick="loadContent('viewexamsSchedulebyteacher.php')">➤ Manage Exams</a>
    </div>
    <a onclick="toggleSubmenu('resultMenu')">📊 Results ▼</a>
    <div class="submenu" id="resultMenu">
      <a onclick="loadContent('publishResults.php')">➤ Publish Results</a>
      
    </div>
    <a onclick="loadContent('profile.php')">👤 Profile</a>
  </div>

  <!-- Toggle Button -->
  <div class="toggle-btn" id="toggleBtn" onclick="toggleSidebar()">❮</div>

  <!-- Main -->
  <div class="main" id="main">
    <div class="topbar">
      <div class="title">Student Result Management System</div>
      <div><a href="alogout.php">Logout</a></div>
    </div>

    <!-- Dashboard Content -->
    <div class="content" id="dashboardContent">
      <div class="welcome">Welcome, <?php echo htmlspecialchars($teacherName); ?> 👩‍🏫</div>
      <div class="cards">
        <div class="card">
          <h3>Students</h3>
          <p>View and manage students.</p>
          <button class="btn blue" onclick="loadContent('viewstudentsbyTeacher.php')">Go to Students</button>
        </div>
        <div class="card">
          <h3>Exams</h3>
          <p>Create, schedule, and manage exams.</p>
          <button class="btn green" onclick="loadContent('viewexamsSchedulebyteacher.php')">Go to Exams</button>
        </div>
        <div class="card">
          <h3>Results</h3>
          <p>Publish and manage exam results.</p>
          <button class="btn yellow" onclick="loadContent('publishResults.php')">Go to Results</button>
        </div>
        <div class="card">
          <h3>Profile</h3>
          <p>Update your account details.</p>
          <button class="btn cyan" onclick="loadContent('profile.php')">Edit Profile</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function toggleSidebar() {
      const sidebar = document.getElementById("sidebar");
      const toggleBtn = document.getElementById("toggleBtn");
      sidebar.classList.toggle("closed");
      toggleBtn.innerHTML = sidebar.classList.contains("closed") ? "❯" : "❮";
    }

    function toggleSubmenu(id) {
      const menu = document.getElementById(id);
      menu.style.display = (menu.style.display === "flex") ? "none" : "flex";
      menu.style.flexDirection = "column";
    }

    function loadContent(page) {
      const contentDiv = document.getElementById("dashboardContent");
      if (page === "home") {
        contentDiv.innerHTML = `
          <div class="welcome">Welcome, <?php echo htmlspecialchars($teacherName); ?> 👩‍🏫</div>
          <div class="cards">
            <div class="card">
              <h3>Students</h3>
              <p>View and manage students.</p>
              <button class="btn blue" onclick="loadContent('viewstudentsbyTeacher.php')">Go to Students</button>
            </div>
            <div class="card">
              <h3>Exams</h3>
              <p>Create, schedule, and manage exams.</p>
              <button class="btn green" onclick="loadContent('viewexamsSchedulebyteacher.php')">Go to Exams</button>
            </div>
            <div class="card">
              <h3>Results</h3>
              <p>Publish and manage exam results.</p>
              <button class="btn yellow" onclick="loadContent('publishResults.php')">Go to Results</button>
            </div>
            <div class="card">
              <h3>Profile</h3>
              <p>Update your account details.</p>
              <button class="btn cyan" onclick="loadContent('profile.php')">Edit Profile</button>
            </div>
          </div>
        `;
      } else {
        contentDiv.innerHTML = `<iframe src="${page}" style="width:100%;height:800px;border:none;"></iframe>`;
      }
    }
  </script>
</body>
</html>
