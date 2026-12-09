
<?php
session_start();
include("database.php");

// Handle login
if (isset($_POST['login'])) {
    $class = $_POST['class'];
    $faculty = $_POST['faculty'];
    $gender = $_POST['gender'];
    $roll_number = $_POST['roll_number']; // actually symbol_no
    $email = $_POST['email'];

    $stmt = $conn->prepare("SELECT * FROM students WHERE class_name = ? AND faculty = ? AND symbol_no = ? AND email = ? AND gender = ?");
    $stmt->bind_param("sssss", $class, $faculty, $roll_number, $email, $gender);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $student = $result->fetch_assoc();
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['student_roll'] = $student['symbol_no'];
        $_SESSION['student_class'] = $student['class_name'];
        $_SESSION['student_faculty'] = $student['faculty'];
        $_SESSION['student_gender'] = $student['gender'];

        header("Location: studentDashboard.php");
        exit();
    } else {
        $error = "Invalid details! Please check your class, faculty, gender, symbol number, or email.";
    }
}

// Fetch classes dynamically
$classQuery = $conn->query("SELECT name FROM classes ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Login</title>
<style>
  body {
    margin: 0;
    font-family: sans-serif;
    background-image: url('backgroundimages.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    height: 150vh;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .header {
    text-align: center;
    background: rgb(2, 109, 24);
    color: white;
    padding: 20px;
    font-size: 24px;
    font-weight: bold;
    width: 100%;
  }

  .container {
    width: 350px;
    margin-top: 40px;
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 0 10px #aaa;
  }

  h2 {
    text-align: center;
    color: rgb(2, 109, 24);
    margin-bottom: 20px;
  }

  label {
    margin-top: 10px;
    display: block;
    font-weight: bold;
    color: #333;
  }

  select, input {
    width: 100%;
    padding: 8px;
    margin-top: 5px;
    margin-bottom: 10px;
    border-radius: 5px;
    border: 1px solid #aaa;
  }

  .error {
    color: red;
    text-align: center;
    margin-bottom: 10px;
  }

  button {
    background: rgb(2, 109, 24);
    color: white;
    border: none;
    padding: 10px;
    border-radius: 5px;
    width: 100%;
    cursor: pointer;
    font-size: 16px;
  }

  button:hover {
    background: #035d19;
  }
</style>
</head>
<body>
  <div class="header">Welcome to STUDENT RESULTS MANAGEMENT SYSTEM</div>

  <div class="container">
    <h2>Student Login</h2>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>

    <form method="POST" action="">
      <label>Class:</label>
      <select name="class" id="class" required>
        <option value="">Select Class</option>
        <?php while ($row = $classQuery->fetch_assoc()) { ?>
          <option value="<?= htmlspecialchars($row['name']) ?>"><?= htmlspecialchars($row['name']) ?></option>
        <?php } ?>
      </select>

      <label>Faculty:</label>
      <select name="faculty" id="faculty" required>
        <option value="">Select Faculty</option>
      </select>

      <label>Gender:</label>
      <select name="gender" required>
        <option value="">Select Gender</option>
        <option>Male</option>
        <option>Female</option>
        <option>Other</option>
      </select>

      <label>Symbol Number:</label>
      <input type="text" name="roll_number" required>

      <label>Email:</label>
      <input type="email" name="email" required>

      <button type="submit" name="login">Login</button>
    </form>
  </div>

  <script>
    const facultyData = {
      'Class 11': ['Science', 'Management', 'Hotel Management', 'Education Science'],
      'Class 12': ['Science', 'Management', 'Hotel Management', 'Education Science'],
      '11': ['Science', 'Management', 'Hotel Management', 'Education Science'],
      '12': ['Science', 'Management', 'Hotel Management', 'Education Science']
    };

    document.getElementById('class').addEventListener('change', function () {
      const selectedClass = this.value.trim();
      const facultySelect = document.getElementById('faculty');
      facultySelect.innerHTML = '<option value="">Select Faculty</option>';

      if (facultyData[selectedClass]) {
        facultyData[selectedClass].forEach(faculty => {
          const option = document.createElement('option');
          option.value = faculty;
          option.textContent = faculty;
          facultySelect.appendChild(option);
        });
      } else {
        const option = document.createElement('option');
        option.value = '';
        option.textContent = 'No faculties available';
        facultySelect.appendChild(option);
      }
    });
  </script>
</body>
</html>
