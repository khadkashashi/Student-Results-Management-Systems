<?php
session_start();
include("database.php");

if (!isset($_SESSION['admin'])) {
    echo "<p style='color:red;font-weight:bold;'>⚠️ Admin login required!</p>";
    exit();
}

$search_class = $_POST['class_name'] ?? '';
$search_faculty = $_POST['faculty'] ?? '';
$search_symbol = $_POST['symbol_no'] ?? '';
$exam_id = $_POST['exam_id'] ?? '';

$exams = [];
if($search_class && $search_faculty){
    // Fetch exams relevant to this class & faculty
    $stmt = $conn->prepare("SELECT id, name FROM exams WHERE class_name=? AND faculty=? ORDER BY id ASC");
    $stmt->bind_param("ss", $search_class, $search_faculty);
    $stmt->execute();
    $res = $stmt->get_result();
    $exams = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$results = [];
$grand_total = 0;
$max_total_marks = 0;
$student_name = '';
$sum_grade = '';
$selected_exam_name = '';

if(isset($_POST['search'])){
    // Fetch student
    $stmt = $conn->prepare("SELECT id, first_name, last_name FROM students WHERE TRIM(class_name)=? AND TRIM(faculty)=? AND TRIM(symbol_no)=? LIMIT 1");
    $stmt->bind_param("sss",$search_class,$search_faculty,$search_symbol);
    $stmt->execute();
    $res = $stmt->get_result();
    $student = $res->fetch_assoc();
    $stmt->close();

    if(!$student){
        $error = "⚠️ No student found for this class, faculty, and symbol number.";
    } else {
        $student_id = $student['id'];
        $student_name = $student['first_name'].' '.$student['last_name'];

        // Get selected exam name
        $stmt = $conn->prepare("SELECT name FROM exams WHERE id=?");
        $stmt->bind_param("i",$exam_id);
        $stmt->execute();
        $stmt->bind_result($selected_exam_name);
        $stmt->fetch();
        $stmt->close();

        // Fetch results
        $stmt = $conn->prepare("
            SELECT s.subject_name AS subject, es.full_marks, es.theory_marks AS theory_full, es.practical_marks AS practical_full, 
                   r.theory_score, r.practical_score, r.total_score, r.grade, r.status
            FROM results r
            JOIN subjects s ON r.subject_id=s.id
            JOIN exam_subjects es ON es.subject_id=s.id AND es.exam_id=r.exam_id
            WHERE r.student_id=? AND r.exam_id=?
        ");
        $stmt->bind_param("ii",$student_id,$exam_id);
        $stmt->execute();
        $res = $stmt->get_result();

        $temp_results = [];
        $max_total_marks=0;
        $has_fail=false;
        while($row=$res->fetch_assoc()){
            $max_total_marks += $row['full_marks'];
            if(strtolower($row['status'])=='fail') $has_fail=true;
            $temp_results[]=$row;
        }
        $stmt->close();

        // Process results
        $grand_total=0;
        foreach($temp_results as $row){
            if(strtolower($row['status'])=='fail'){
                $row['display_grade']='NG';
                $row['total_score']=0; // subject total=0
            }else{
                $row['display_grade']=$row['grade'];
                $grand_total+=$row['total_score'];
            }
            $results[]=$row;
        }

        if($has_fail){
            $grand_total=0;
            $percentage=0;
            $sum_grade='NG';
        } else {
            $percentage = $max_total_marks>0?($grand_total/$max_total_marks)*100:0;
            if($percentage>=80)$sum_grade="A+";
            elseif($percentage>=70)$sum_grade="A";
            elseif($percentage>=60)$sum_grade="B+";
            elseif($percentage>=50)$sum_grade="B";
            elseif($percentage>=40)$sum_grade="C";
            else $sum_grade="F";
        }
    }
}
?>

<div style="padding:15px;font-family:Arial,sans-serif;">
<h2>View Student Results</h2>

<!-- Filter Form -->
<form method="POST" style="margin-bottom:20px;">
    <select name="class_name" required onchange="this.form.submit()">
        <option value="">-- Select Class --</option>
        <option value="11" <?= $search_class=='11'?'selected':'' ?>>Class 11</option>
        <option value="12" <?= $search_class=='12'?'selected':'' ?>>Class 12</option>
    </select>

    <select name="faculty" required onchange="this.form.submit()">
        <option value="">-- Select Faculty --</option>
        <option value="Science" <?= $search_faculty=='Science'?'selected':'' ?>>Science</option>
        <option value="Management" <?= $search_faculty=='Management'?'selected':'' ?>>Management</option>
        <option value="Hotel Management" <?= $search_faculty=='Hotel Management'?'selected':'' ?>>Hotel Management</option>
        <option value="Education Science" <?= $search_faculty=='Education Science'?'selected':'' ?>>Education Science</option>
    </select>

    <input type="text" name="symbol_no" placeholder="Symbol Number" value="<?= htmlspecialchars($search_symbol); ?>" required>

    <select name="exam_id" required>
        <option value="">-- Select Exam --</option>
        <?php foreach($exams as $exam): ?>
            <option value="<?= $exam['id']; ?>" <?= ($exam_id==$exam['id'])?'selected':'' ?>>
                <?= htmlspecialchars($exam['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" name="search" style="padding:8px 12px; background:#007bff;color:#fff;border:none;border-radius:6px;">Search</button>
</form>

<!-- Results Table -->
<?php if(!empty($results)): ?>
    <h3>Results for: <?= htmlspecialchars($student_name); ?> | Class: <?= htmlspecialchars($search_class); ?> | Faculty: <?= htmlspecialchars($search_faculty); ?> | Exam: <?= htmlspecialchars($selected_exam_name); ?></h3>
    <table border="1" cellpadding="8" cellspacing="0" style="border-collapse:collapse; width:100%; margin-top:10px;">
        <thead>
            <tr>
                <th>SN</th>
                <th>Subject</th>
                <th>Full Marks</th>
                <th>Theory FM</th>
                <th>Practical FM</th>
                <th>Obtained Theory</th>
                <th>Obtained Practical</th>
                <th>Total</th>
                <th>Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $sn=1; foreach($results as $r): ?>
            <tr <?= $r['display_grade']=='NG'?'style="background:#ffcccc;"':'' ?>>
                <td><?= $sn++; ?></td>
                <td><?= htmlspecialchars($r['subject']); ?></td>
                <td><?= $r['full_marks']; ?></td>
                <td><?= $r['theory_full']; ?></td>
                <td><?= $r['practical_full']; ?></td>
                <td><?= $r['theory_score']; ?></td>
                <td><?= $r['practical_score']; ?></td>
                <td><?= $r['total_score']; ?></td>
                <td><?= $r['display_grade']; ?></td>
                <td><?= ($r['display_grade']=='NG')?'Fail':$r['status']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top:15px; font-weight:bold;">
        Grand Total: <?= $grand_total; ?> / <?= $max_total_marks; ?> <br>
        Percentage: <?= number_format($percentage,2); ?>% <br>
        Overall Grade: <?= $sum_grade; ?>
    </div>

    <button onclick="printResults()" style="margin-top:20px; padding:10px 15px; background:#28a745; color:#fff; border:none; border-radius:6px; cursor:pointer;">🖨️ Print Result</button>

    <script>
        function printResults(){
            var content = document.getElementById('results-section').innerHTML;
            var original = document.body.innerHTML;
            document.body.innerHTML = content;
            window.print();
            document.body.innerHTML = original;
        }
    </script>
<?php elseif(isset($error)): ?>
    <p style="color:red; font-weight:bold;"><?= $error ?></p>
<?php endif; ?>
</div>
