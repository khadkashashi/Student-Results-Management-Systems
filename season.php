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

// ✅ Set a season as current
if (isset($_GET['set_current'])) {
    $season_id = intval($_GET['set_current']);
    $conn->query("UPDATE seasons SET is_current = 0"); // reset all
    $conn->query("UPDATE seasons SET is_current = 1 WHERE id = $season_id");
    header("Location: season.php");
    exit();
}

// ✅ Fetch all seasons (ordered)
$seasons = $conn->query("SELECT * FROM seasons ORDER BY id ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Seasons</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
        }
        h2 {
            margin-bottom: 15px;
        }
        table { 
            border-collapse: collapse; 
            width: 70%; 
            background: #f9f9f9;
        }
        th, td { 
            padding: 12px; 
            border: 1px solid #ccc; 
            text-align: center; 
        }
        th {
            background: #eee;
        }
        a.button {
            padding: 6px 12px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        a.button:hover {
            background: #0056b3;
        }
        .current {
            color: green;
            font-weight: bold;
        }
        .not-current {
            color: red;
        }
    </style>
</head>
<body>
    <h2>📅 Session Management</h2>

    <p>
        <a href="addSeason.php" class="button">+ Add Season</a>
        <a href="promote.php" class="button">Promote Students</a>
    </p>

    <table>
        <tr>
            <th>ID</th>
            <th>Session Name</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php while ($row = $seasons->fetch_assoc()) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td>
                    <?php if ($row['is_current']) { ?>
                        <span class="current">✅ Current</span>
                    <?php } else { ?>
                        <span class="not-current">❌ Not Current</span>
                    <?php } ?>
                </td>
                <td>
                    <?php if (!$row['is_current']) { ?>
                        <a href="?set_current=<?php echo $row['id']; ?>" class="button">Set as Current</a>
                    <?php } else { ?>
                        <em>Active</em>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
