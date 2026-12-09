<?php
include("database.php");

$query = "SELECT * FROM notice ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
  while ($row = mysqli_fetch_assoc($result)) {
    echo "<div class='notice-item'>";
    echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
    echo "<p>" . nl2br(htmlspecialchars($row['description'])) . "</p>";
    echo "<small>Published on: " . $row['created_at'] . "</small>";
    echo "</div>";
  }
} else {
  echo "<p style='text-align:center;color:#555;'>No notices available right now.</p>";
}
?>
