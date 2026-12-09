<?php 
session_start();
if (!isset($_SESSION['admin'])) {
  header("Location: adminLogin.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="dashboard.css">
  <style>
    /* iframe styling */
    #dashboardContent iframe {
      width: 100%;
      height: 800px;
      border: none;
    }
    #subjectsContainer {
      margin-top: 15px;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 8px;
    }
    #subjectsContainer h3 { margin: 10px 0 5px; }

    /* Compulsory subjects fixed left alignment */
    #subjectsContainer label {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      margin: 3px 0;
      font-size: 15px;
      width: fit-content;
    }
    #subjectsContainer input[type="checkbox"] {
      margin-right: 8px;
      transform: scale(1.1);
    }

    .choose-group {
      display: flex;
      gap: 15px;
      margin: 10px 0;
    }
    .choose-group select {
      width: 200px;
      padding: 5px;
      font-size: 14px;
      border-radius: 6px;
    }
    .export-btn {
      padding: 8px 12px;
      background: #28a745;
      color: white;
      text-decoration: none;
      border-radius: 6px;
      font-size: 14px;
    }
    .export-btn:hover { background: #218838; }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <h2>SRMS - Admin</h2>
    <a onclick="loadContent('Home')">🏠 Home</a>
    <a onclick="toggleSubmenu('studentMenu')">👨‍🎓 Students ▼</a>
    <div class="submenu" id="studentMenu">
      <a onclick="loadContent('Registration')">📝 Registration</a>
      <a onclick="loadContent('View Students')">👥 View Students</a>
      <a onclick="loadContent('Faculty')">🏫 Faculty</a>
      <a onclick="loadContent('View Results')">📊 View Results</a>
      <a onclick="loadContent('season')">📊 Session</a>
      <a onclick="loadContent('season students')">📊 Session students</a>
      <a onclick="loadContent('exam')">📊 Exam</a>
    </div>
    <a onclick="toggleSubmenu('subjectMenu')">📚 Subject ▼</a>
    <div class="submenu" id="subjectMenu">
      <a onclick="loadContent('Class 11')">📝 Class 11</a>
      <a onclick="loadContent('Class 12')">📝 Class 12</a>
    </div>
    <a onclick="loadContent('Notice')">💬 Notice</a>
    <a onclick="loadContent('Manage Users')">👥 Manage Users</a>
  </div>

  <!-- Toggle Button -->
  <div class="toggle-btn" id="toggleBtn" onclick="toggleSidebar()">❮</div>

  <!-- Main -->
  <div class="main" id="main">
    <div class="topbar">
      <div class="title">Student Result Management System</div>
      <div><a href="alogout.php" style="color:white; text-decoration:none;">Logout</a></div>
    </div>

    <!-- Dashboard Content -->
    <div class="content" id="dashboardContent">
      <iframe src="home.php"></iframe>
    </div>
  </div>

  <script>
    // Sidebar toggle
    function toggleSidebar() {
      document.getElementById("sidebar").classList.toggle("closed");
      document.getElementById("main").classList.toggle("expanded");
    }

    // Submenu toggle
    function toggleSubmenu(id) {
      const menu = document.getElementById(id);
      menu.style.display = menu.style.display === "flex" ? "none" : "flex";
      menu.style.flexDirection = "column";
    }

    // Load Content
    function loadContent(page) {
      const content = document.getElementById("dashboardContent");

      if (page === "Registration") {
        content.innerHTML = `
          <h2>Student Registration</h2>
          <form method="POST" action="register.php">
            <input type="text" name="first_name" placeholder="First Name" required>
            <input type="text" name="middle_name" placeholder="Middle Name">
            <input type="text" name="last_name" placeholder="Last Name" required>
            <input type="date" name="dob" required>
            <input type="text" name="mother_name" placeholder="Mother's Name" required>
            <input type="text" name="father_name" placeholder="Father's Name" required>
            <select name="gender" required>
              <option value="">Select Gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
            <select name="class_name" required>
              <option value="">Select Class</option>
              <option value="11">Class 11</option>
              <option value="12">Class 12</option>
            </select>

            <select name="faculty" id="facultySelect" required onchange="updateSubjects()">
              <option value="">Select Faculty</option>
              <option value="Science">Science</option>
              <option value="Management">Management</option>
              <option value="Hotel Management">Hotel Management</option>
              <option value="Education Science">Education Science</option>
            </select>

            <div id="subjectsContainer"></div>

            <input type="text" name="symbol_no" placeholder="Symbol Number" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="contact" placeholder="Contact Number" required>
            <button type="submit">Register Student</button>
          </form>
        `;
      }
      else if (page === "View Students") {
        content.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h2>All Students</h2>
            <a href="exportStudents.php" target="_blank" class="export-btn">⬇ Export to Excel</a>
          </div>
          <iframe src="viewStudents.php"></iframe>
        `;
      }
      else if (page === "Class 11") {
        content.innerHTML = `<iframe src="classSubjects.php?class=11"></iframe>`;
      }
      else if (page === "Class 12") {
        content.innerHTML = `<iframe src="classSubjects1.php?class=12"></iframe>`;
      }
      else if (page === "Faculty") {
        content.innerHTML = `<iframe src="faculty.php"></iframe>`;
      }
      else if (page === "Notice") {
        content.innerHTML = `<iframe src="notice.php"></iframe>`;
      }
      else if (page === "Manage Users") {
        content.innerHTML = `<iframe src="manageUsers.php"></iframe>`;
      }
      else if (page === "season") {
        content.innerHTML = `<iframe src="season.php"></iframe>`;
      }
      else if (page === "season students") {
        content.innerHTML = `<iframe src="seasonStudents.php"></iframe>`;
      }
      else if (page === "exam") {
        content.innerHTML = `<iframe src="manageExams.php"></iframe>`;
      }
      else if (page === "View Results") {
        content.innerHTML = `<iframe src="ViewresultsbyAdmin.php"></iframe>`;
      }
      else if (page === "Home") {
        content.innerHTML = `<iframe src="home.php"></iframe>`;
      }
    }

    // Update subjects
    function updateSubjects() {
      const faculty = document.getElementById("facultySelect").value;
      const container = document.getElementById("subjectsContainer");

      let html = `
        <h3>Compulsory Subjects</h3>
        <label><input type="checkbox" name="subjects[]" value="English" checked disabled> English</label>
        <label><input type="checkbox" name="subjects[]" value="Nepali" checked disabled> Nepali</label>
      `;

      if (faculty === "Science") {
        html += `
          <label><input type="checkbox" name="subjects[]" value="Physics" checked disabled> Physics</label>
          <label><input type="checkbox" name="subjects[]" value="Chemistry" checked disabled> Chemistry</label>
          <h3>Choose Subjects</h3>
          <div class="choose-group">
            <select name="subjects[]">
              <option value="Biology">Biology</option>
              <option value="Computer Science">Computer Science</option>
            </select>
            <select name="subjects[]">
              <option value="Math">Math</option>
              <option value="Social">Social</option>
            </select>
          </div>
        `;
      }
      else if (faculty === "Management") {
        html += `
          <label><input type="checkbox" name="subjects[]" value="Account" checked disabled> Account</label>
          <label><input type="checkbox" name="subjects[]" value="Economics" checked disabled> Economics</label>
          <h3>Choose Subjects</h3>
          <div class="choose-group">
            <select name="subjects[]">
              <option value="Math">Math</option>
              <option value="Social">Social</option>
            </select>
            <select name="subjects[]">
              <option value="Business">Business</option>
              <option value="Computer Science">Computer Science</option>
            </select>
          </div>
        `;
      }
      else if (faculty === "Hotel Management") {
        html += `
          <label><input type="checkbox" name="subjects[]" value="Hotel Management" checked disabled> Hotel Management</label>
          <label><input type="checkbox" name="subjects[]" value="Account" checked disabled> Account</label>
          <h3>Choose Subjects</h3>
          <div class="choose-group">
            <select name="subjects[]">
              <option value="Math">Math</option>
              <option value="Social">Social</option>
            </select>
            <select name="subjects[]">
              <option value="Business">Business</option>
              <option value="Computer Science">Computer Science</option>
            </select>
          </div>
        `;
      }
      else if (faculty === "Education Science") {
        html += `
          <label><input type="checkbox" name="subjects[]" value="Education Administration" checked disabled> Education Administration</label>
          <label><input type="checkbox" name="subjects[]" value="Curriculum Design" checked disabled> Curriculum Design</label>
          <h3>Choose Subjects</h3>
          <div class="choose-group">
            <select name="subjects[]">
              <option value="Policy">Policy</option>
              <option value="Methodology">Methodology</option>
            </select>
          </div>
        `;
      }

      container.innerHTML = html;
    }
  </script>
</body>
</html>
