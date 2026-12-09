<?php
session_start();
if (!isset($_SESSION['teacher'])) {
    header("Location: teacherLogin.php");
    exit();
}

include("database.php");

$teacher_id = $_SESSION['teacher']; // teacher stores the id

// Handle profile update
if (isset($_POST['saveProfile'])) {
    $bio = trim($_POST['bio']);
    
    // Handle Image Upload
    if (!empty($_FILES['profilePic']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES["profilePic"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["profilePic"]["tmp_name"], $targetFilePath)) {
            $profilePic = $fileName;
            $stmt = $conn->prepare("UPDATE teachers SET bio=?, profile_pic=? WHERE id=?");
            $stmt->bind_param("ssi", $bio, $profilePic, $teacher_id);
        }
    } else {
        $stmt = $conn->prepare("UPDATE teachers SET bio=? WHERE id=?");
        $stmt->bind_param("si", $bio, $teacher_id);
    }

    if (isset($stmt)) {
        $stmt->execute();
        $stmt->close();
    }

    header("Location: profile.php?updated=1");
    exit();
}

// Fetch Teacher Info
$result = $conn->query("SELECT fname, lname, email, profile_pic, bio FROM teachers WHERE id='$teacher_id'");
$teacher = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Profile</title>
  <style>
    body {
        font-family: Arial, sans-serif;
        background: #f4f6f8;
    }
    .profile-container {
        width: 420px;
        margin: 50px auto;
        text-align: center;
        padding: 25px;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0,0,0,0.15);
    }
    .profile-pic {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #4CAF50;
    }
    h2 {
        margin-top: 15px;
        color: #333;
    }
    textarea {
        width: 100%;
        height: 120px;
        margin-top: 15px;
        padding: 10px;
        font-size: 14px;
        border-radius: 6px;
        border: 1px solid #ccc;
        resize: none;
    }
    button {
        margin-top: 15px;
        padding: 10px 20px;
        background: #28a745;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 15px;
    }
    button:hover {
        background: #218838;
    }
  </style>
</head>
<body>
<div class="profile-container">
    <h2><?php echo htmlspecialchars($teacher['fname'] . " " . $teacher['lname']); ?>'s Profile</h2>
    
    <!-- Profile Picture -->
    <img src="uploads/<?php echo !empty($teacher['profile_pic']) ? $teacher['profile_pic'] : 'default.png'; ?>" 
         class="profile-pic" alt="Profile Picture">

    <!-- Upload Form -->
    <form action="profile.php" method="POST" enctype="multipart/form-data">
        <input type="file" name="profilePic"><br><br>
        
        <!-- Bio Section -->
        <textarea name="bio" maxlength="200" placeholder="Write about yourself (max 200 words)..."><?php echo htmlspecialchars($teacher['bio']); ?></textarea>
        
        <br>
        <button type="submit" name="saveProfile">Save Profile</button>
    </form>
    
</div>
</body>
</html>
