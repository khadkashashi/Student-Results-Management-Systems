<?php
session_start();
include("database.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

// ---------- CREATE NOTICE ----------
if (isset($_POST['publish'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO notice (title, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $title, $description);
    $stmt->execute();
    $message = "✅ Notice Published Successfully!";
}

// ---------- DELETE NOTICE ----------
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM notice WHERE id=$id");
    $message = "🗑️ Notice Deleted Successfully!";
}

// ---------- FETCH ALL NOTICES ----------
$notices = $conn->query("SELECT * FROM notice ORDER BY created_at DESC");

// ---------- FETCH LATEST NOTICE ----------
$latest = $conn->query("SELECT * FROM notice ORDER BY created_at DESC LIMIT 1");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Notices</title>
    <style>
        body {
            font-family: Arial;
            background: #f4f6f8;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            color: #007BFF;
        }
        form {
            margin-bottom: 25px;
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
            background: #007BFF;
            color: white;
            border: none;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #007BFF;
            color: white;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .actions a {
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 4px;
            margin-right: 5px;
        }
        .edit-btn {
            background: #ffc107;
            color: #000;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        .msg {
            text-align: center;
            color: green;
            font-weight: bold;
        }
        .notice-section {
            background: #e9f7ef;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .notice-section h3 {
            margin-top: 0;
        }
        .notice-section small {
            color: #555;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>📰 Manage Notices</h2>

    <?php if (!empty($message)) echo "<p class='msg'>$message</p>"; ?>

    <!-- Latest Notice Section -->
    <?php
    if ($latest->num_rows > 0) {
        $row = $latest->fetch_assoc();
        echo "<div class='notice-section'>";
        echo "<h3>📢 Latest Notice: " . htmlspecialchars($row['title']) . "</h3>";
        echo "<p>" . nl2br(htmlspecialchars($row['description'])) . "</p>";
        echo "<small>Published on: " . date('d M Y', strtotime($row['created_at'])) . "</small>";
        echo "</div>";
    } else {
        echo "<div class='notice-section'><p>No notices found.</p></div>";
    }
    ?>

    <!-- Publish Notice Form -->
    <form method="POST">
        <input type="text" name="title" placeholder="Notice Title" required>
        <textarea name="description" placeholder="Notice Description" rows="5" required></textarea>
        <button type="submit" name="publish">Publish Notice</button>
    </form>

    <!-- Notice List -->
    <table>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Description</th>
            <th>Published On</th>
            <th>Actions</th>
        </tr>
        <?php while ($row = $notices->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
                <td class="actions">
                    <a href="editNotice.php?id=<?php echo $row['id']; ?>" class="edit-btn">✏️ Edit</a>
                    <a href="?delete=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Delete this notice?')">🗑 Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
