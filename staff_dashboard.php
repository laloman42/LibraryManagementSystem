<?php
require_once "config.php";

if (!isset($_SESSION["staff_id"])) {
    header("Location: staff_login.php");
    exit;
}

$staffId = $_SESSION["staff_id"];
$staffName = $_SESSION["staff_name"];
$today = date("Y-m-d");
$currentTime = date("H:i:s");
$message = "";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE staff_id = ? AND attendance_date = ?");
$stmt->execute([$staffId, $today]);
$todayRecord = $stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] === "POST" && verify_csrf()) {
    $action = $_POST["action"] ?? "";

    if ($action === "check_in" && !$todayRecord) {
        $insert = $pdo->prepare("INSERT INTO attendance (staff_id, attendance_date, check_in_time, status) VALUES (?, ?, ?, 'Present')");
        $insert->execute([$staffId, $today, $currentTime]);
        $message = "Check-in successful!";
    } elseif ($action === "check_out" && $todayRecord && !$todayRecord["check_out_time"]) {
        $update = $pdo->prepare("UPDATE attendance SET check_out_time = ? WHERE id = ?");
        $update->execute([$currentTime, $todayRecord["id"]]);
        $message = "Check-out successful!";
    }
    
    $stmt->execute([$staffId, $today]);
    $todayRecord = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard | LibraryHub</title>
    <style>
        body { margin:0; padding:25px; font-family:Arial, sans-serif; background:#080e1b; color:#f8fafc; }
        .container { max-width:500px; margin:auto; background:#111c2e; padding:30px; border-radius:12px; border:1px solid #26374d; }
        h1 { color:#38bdf8; text-align:center; font-size:22px; }
        .btn { padding:12px 20px; border:none; border-radius:6px; font-weight:bold; cursor:pointer; width:100%; margin-top:15px; font-size:16px; }
        .btn-checkin { background:#22c55e; color:#052e16; }
        .btn-checkout { background:#f59e0b; color:#451a03; }
        .info { background:#16243a; padding:15px; border-radius:8px; margin:20px 0; text-align:center; }
        .logout { display:block; text-align:center; margin-top:20px; color:#f87171; text-decoration:none; font-weight:bold; }
    </style>
</head>
<body>
<div class="container">
    <h1>👋 Welcome, <?= e($staffName) ?></h1>
    
    <?php if ($message): ?><p style="color:#4ade80; text-align:center; font-weight:bold;"><?= e($message) ?></p><?php endif; ?>

    <div class="info">
        <h3>Date: <?= $today ?></h3>
        <p><strong>Check-in Time:</strong> <?= $todayRecord["check_in_time"] ?? "Not Marked" ?></p>
        <p><strong>Check-out Time:</strong> <?= $todayRecord["check_out_time"] ?? "Not Marked" ?></p>
    </div>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if (!$todayRecord): ?>
            <button type="submit" name="action" value="check_in" class="btn btn-checkin">Check In Now</button>
        <?php elseif (!$todayRecord["check_out_time"]): ?>
            <button type="submit" name="action" value="check_out" class="btn btn-checkout">Check Out Now</button>
        <?php else: ?>
            <p style="text-align:center; color:#94a3b8; font-weight:bold;">You have completed your attendance for today!</p>
        <?php endif; ?>
    </form>

    <a class="logout" href="staff_logout.php">Logout</a>
</div>
</body>
</html>