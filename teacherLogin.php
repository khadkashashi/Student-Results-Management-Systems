<?php
session_start();
include("database.php");

$emailError = $contactError = $bothError = "";
$stayOnRegister = false;

// =======================
// Teacher Registration
// =======================
if (isset($_POST['register'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->query("SELECT * FROM teachers WHERE email='$email' OR contact='$contact'");

    $emailExists = false;
    $contactExists = false;

    while ($row = $check->fetch_assoc()) {
        if ($row['email'] === $email) $emailExists = true;
        if ($row['contact'] === $contact) $contactExists = true;
    }

    if ($emailExists && $contactExists) {
        $bothError = "Email and contact already exist!";
        $stayOnRegister = true;
    } elseif ($emailExists) {
        $emailError = "Email already exists!";
        $stayOnRegister = true;
    } elseif ($contactExists) {
        $contactError = "Contact number already exists!";
        $stayOnRegister = true;
    } else {
        $conn->query("INSERT INTO teachers (fname, lname, email, contact, password, approved, status, created_at) 
                      VALUES ('$fname', '$lname', '$email', '$contact', '$password', 0, 1, NOW())");
        echo "<script>alert('Registration successful! Wait for admin approval.');</script>";
    }
}

// =======================
// Teacher Login
// =======================
if (isset($_POST['login'])) {
    $email = trim($_POST['login_email']);
    $password = $_POST['login_password'];
    $result = $conn->query("SELECT * FROM teachers WHERE email='$email'");

    if ($result->num_rows === 1) {
        $teacher = $result->fetch_assoc();

        if ($teacher['approved'] == 0) {
            echo "<script>alert('Your account is awaiting approval by Admin.');</script>";
        } elseif (password_verify($password, $teacher['password'])) {
            $_SESSION['teacher'] = $teacher['id']; // ✅ make consistent with your other files
            $_SESSION['teacher_name'] = $teacher['fname'] . " " . $teacher['lname'];

            header("Location: teacher_dashboard.php");
            exit();
        } else {
            echo "<script>alert('Incorrect password.');</script>";
        }
    } else {
        echo "<script>alert('Teacher not found.');</script>";
    }
}


// =======================
// Password Reset
// =======================
if (isset($_POST['forgot'])) {
    $email = trim($_POST['reset_email']);
    $newpass = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if ($newpass !== $confirm) {
        echo "<script>alert('Passwords do not match.');</script>";
    } else {
        $result = $conn->query("SELECT * FROM teachers WHERE email='$email'");
        if ($result->num_rows === 1) {
            $hashed = password_hash($newpass, PASSWORD_DEFAULT);
            $conn->query("UPDATE teachers SET password='$hashed' WHERE email='$email'");
            echo "<script>alert('Password reset successful!');</script>";
        } else {
            echo "<script>alert('Email is not valid.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Teacher Portal</title>
<style>
body { margin: 0; font-family: sans-serif; background: #f0f2f5;}
.header { text-align: center; background:  rgb(2, 109, 24); color: white; padding: 20px; font-size: 24px; font-weight: bold; }
.container { width: 350px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px #aaa; }
.tabs { display: flex; justify-content: space-around; margin-bottom: 20px; }
.tabs button { padding: 10px; cursor: pointer; border: none; background: #ddd; border-radius: 5px; }
.tabs button.active { background:  rgb(2, 109, 24); color: white; }
form { display: none; flex-direction: column; }
form.active { display: flex; }
input { margin-bottom: 10px; padding: 8px; border: 1px solid #aaa; border-radius: 4px; }
.error-message { color: red; font-size: 14px; margin-bottom: 10px; }
.forgot-link { text-align: right; font-size: 13px; margin-bottom: 10px; }
.forgot-link a { color:  rgb(2, 109, 24); text-decoration: none; }
.forgot-link a:hover { text-decoration: underline; }
button[type="submit"] { background:  rgb(2, 109, 24); color: white; border: none; padding: 10px; border-radius: 5px; }
</style>
</head>
<body onload="<?php if($stayOnRegister) echo 'showForm(\'register\')'; ?>">
<div class="header">Welcome To Student Results Management System</div>
<div class="container">
    <div class="tabs">
        <button onclick="showForm('login')" class="<?php echo !$stayOnRegister?'active':''; ?>">Login</button>
        <button onclick="showForm('register')" class="<?php echo $stayOnRegister?'active':''; ?>">Register</button>
    </div>

    <!-- Login Form -->
    <form id="login" class="<?php echo !$stayOnRegister?'active':''; ?>" method="POST">
        <input type="email" name="login_email" placeholder="Email" required>
        <input type="password" name="login_password" placeholder="Password" required>
        <div class="forgot-link"><a href="#" onclick="showForgotForm()">Forgot Password?</a></div>
        <button type="submit" name="login">Login</button>
    </form>

    <!-- Register Form -->
    <form id="register" method="POST" name="registerForm" onsubmit="return validateRegister();" class="<?php echo $stayOnRegister?'active':''; ?>">
        <?php if(!empty($bothError)): ?><div class="error-message"><?php echo $bothError; ?></div><?php endif; ?>
        <?php if(!empty($emailError)): ?><div class="error-message"><?php echo $emailError; ?></div><?php endif; ?>
        <?php if(!empty($contactError)): ?><div class="error-message"><?php echo $contactError; ?></div><?php endif; ?>
        <input type="text" name="fname" placeholder="First Name" required>
        <input type="text" name="lname" placeholder="Last Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="contact" placeholder="Contact Number" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit" name="register">Register</button>
    </form>

    <!-- Forgot Password Form -->
    <form id="forgot" method="POST">
        <input type="email" name="reset_email" placeholder="Registered Email" required>
        <input type="password" name="new_password" placeholder="New Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit" name="forgot">Reset Password</button>
    </form>
</div>

<script>
function showForm(formId) {
    document.querySelectorAll("form").forEach(f => f.classList.remove("active"));
    document.getElementById(formId).classList.add("active");
    document.querySelectorAll(".tabs button").forEach(b => b.classList.remove("active"));
    const btn = document.querySelector(`.tabs button[onclick="showForm('${formId}')"]`);
    if(btn) btn.classList.add("active");
}
function showForgotForm() {
    document.querySelectorAll("form").forEach(f => f.classList.remove("active"));
    document.getElementById("forgot").classList.add("active");
    document.querySelectorAll(".tabs button").forEach(b => b.classList.remove("active"));
}
function validateRegister() {
    const form = document.forms["registerForm"];
    const contact = form["contact"].value.trim();
    const password = form["password"].value;
    const confirm = form["confirm_password"].value;
    if(!/^\d{10}$/.test(contact)){
        alert("Contact number must be exactly 10 digits.");
        return false;
    }
    if(password !== confirm){
        alert("Passwords do not match.");
        return false;
    }
    return true;
}
</script>
</body>
</html>
