<?php
include("database.php");

if (!isset($_GET['class_id']) || !isset($_GET['faculty'])) exit;

$class_id = intval($_GET['class_id']);
$faculty = $conn->real_escape_string(trim($_GET['faculty']));

// Fetch subjects by numeric class id
$subjects = $conn->query("SELECT * FROM subjects WHERE class_name = $class_id AND TRIM(LOWER(faculty)) = LOWER('$faculty')");

// If no results, try by class name string
if($subjects->num_rows == 0){
    $class_row = $conn->query("SELECT name FROM classes WHERE id = $class_id")->fetch_assoc();
    if($class_row){
        $class_name_text = $conn->real_escape_string($class_row['name']);
        $subjects = $conn->query("SELECT * FROM subjects WHERE TRIM(class_name) = '$class_name_text' AND TRIM(LOWER(faculty)) = LOWER('$faculty')");
    }
}

if($subjects->num_rows > 0){
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr>
            <th><input type='checkbox' id='selectAll'> Select All</th>
            <th>Subject Name</th>
            <th>Subject Code</th>
            <th>Exam Date</th>
          </tr>";
    
    while($sub = $subjects->fetch_assoc()){
        echo "<tr>";
        echo "<td><input type='checkbox' class='subject_checkbox' name='subjects[]' value='".htmlspecialchars($sub['id'], ENT_QUOTES)."'></td>";
        echo "<td>" . htmlspecialchars($sub['subject_name'], ENT_QUOTES) . "</td>";
        echo "<td>" . htmlspecialchars($sub['subject_code'], ENT_QUOTES) . "</td>";
        echo "<td><input type='date' name='subject_date[" . $sub['id'] . "]'></td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "No subjects found for this class and faculty.";
}
?>
