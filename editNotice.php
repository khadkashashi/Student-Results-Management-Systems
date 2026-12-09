<?php
session_start();
include("database.php");

if (!isset($_SESSION['admin'])) {
  header("Location: adminLogin.php");
  exit();
}

if (!isset($_GET['id'])) {
  die("Notice ID not provided.");
}

$id = intval($_GET['id']);
$result = $conn->query("SELECT * FROM notice WHERE id=$id");
if ($result->num_rows === 0) {
  die("Notice not found.");
}
$notice = $result->fetch_assoc();

if (isset($_POST['update'])) {
  $title = $_POST['title'];
  $description = $_POST['description'];

  $stmt = $conn->prepare("UPDATE notice SET title=?, description=? WHERE id=?");
  $stmt->bind_param("ssi", $title, $description, $id);
  $stmt->execute();

  header("Location: notice.php?msg=Notice Updated Successfully");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Notice</title>
  <style>
    body {
      font-family: Arial;
      background: #f9f9f9;
      padding: 20px;
    }
    form {
      max-width: 500px;
      margin: auto;
      background: #fff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    input, textarea, button {
      width: 100%;
      margin-top: 10px;
      padding: 10px;
      font-size: 16px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }
    button {
      background: #28a745;
      color: white;
      border: none;
      cursor: pointer;
    }
    button:hover {
      background: #218838;
    }
  </style>
</head>
<body>
  <h2 style="text-align:center;">✏️ Edit Notice</h2>
  <form method="POST">
    <input type="text" name="title" value="<?php echo htmlspecialchars($notice['title']); ?>" required>
    <textarea name="description" rows="5" required><?php echo htmlspecialchars($notice['description']); ?></textarea>
    <button type="submit" name="update">Update Notice</button>
  </form>
</body>
</html>
