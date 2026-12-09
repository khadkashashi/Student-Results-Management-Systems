<?php
include("database.php");

$result = $conn->query("SELECT * FROM notice ORDER BY created_at DESC LIMIT 1");
if ($result->num_rows > 0) {
  $row = $result->fetch_assoc();
  echo "<div class='notice-section'>";
  echo "<h2>📢 Latest Notice</h2>";
  echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
  echo "<p>" . nl2br(htmlspecialchars($row['description'])) . "</p>";
  echo "<small>Published on: " . date('d M Y', strtotime($row['created_at'])) . "</small>";
  echo "</div>";
} else {
  echo "<div class='notice-section'><p>No notices found.</p></div>";
}
?>
