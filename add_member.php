<?php
require_once "config.php";

// Restrict access to authenticated users
if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["register_member"])) {
    $full_name   = trim($_POST["full_name"]);
    $member_code = trim($_POST["member_code"]);
    $email       = trim($_POST["email"]);
    $phone       = trim($_POST["phone"]);
    $member_type = trim($_POST["member_type"]);

    if (!empty($full_name) && !empty($member_code)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO members (full_name, member_code, email, phone, member_type) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $member_code, $email, $phone, $member_type]);

            $msg = "Member registered successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Member | LibraryHub</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #0d1117; color: #c9d1d9; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: #161b22; padding: 30px; border-radius: 8px; border: 1px solid #30363d; }
        h2 { color: #58a6ff; margin-bottom: 5px; }
        p.subtitle { color: #8b949e; margin-bottom: 25px; }
        label { display: block; margin-top: 15px; margin-bottom: 5px; color: #c9d1d9; font-weight: bold; }
        input[type="text"], input[type="email"], select {
            width: 100%; padding: 12px; border-radius: 6px; border: 1px solid #30363d; background: #0d1117; color: #fff; box-sizing: border-box; font-size: 14px;
        }
        .btn-group { margin-top: 25px; display: flex; gap: 10px; }
        .btn-submit { background-color: #239a3b; color: white; padding: 12px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-submit:hover { background-color: #2ea043; }
        .btn-dashboard { background-color: #21262d; color: #c9d1d9; padding: 12px 20px; border: 1px solid #30363d; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; }
        .btn-dashboard:hover { background-color: #30363d; }
        .alert-success { color: #3fb950; margin-bottom: 15px; }
        .alert-danger { color: #f85149; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="container">
    <h2>👥 Register New Member</h2>
    <p class="subtitle">Enter the details of the person joining your library.</p>

    <?php if(!empty($msg)): ?>
        <div class="alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
        <div class="alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Full Name *</label>
        <input type="text" name="full_name" required>

        <label>Member Code *</label>
        <input type="text" name="member_code" placeholder="e.g. MEM001" required>

        <label>Email Address</label>
        <input type="email" name="email">

        <label>Phone Number</label>
        <input type="text" name="phone">

        <label>Member Type</label>
        <select name="member_type">
            <option value="Student">Student</option>
            <option value="Teacher">Teacher</option>
            <option value="Staff">Staff</option>
            <option value="Other">Other</option>
        </select>

        <div class="btn-group">
            <button type="submit" name="register_member" class="btn-submit">Register Member</button>
            <!-- Link qajeelaa gara dashboard.php -->
            <a href="admin_dashboard.php" class="btn-dashboard">Dashboard</a>
        </div>
    </form>
</div>

</body>
</html>