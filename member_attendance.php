<?php
require_once "config.php";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $memberCode = trim($_POST["member_code"] ?? "");

    if (!empty($memberCode)) {
        // Look up member by code
        $stmt = $pdo->prepare("SELECT id, full_name FROM members WHERE member_code = ?");
        $stmt->execute([$memberCode]);
        $member = $stmt->fetch();

        if ($member) {
            $today = date("Y-m-d");
            $currentTime = date("H:i:s");

            // Check if already checked in today
            $checkStmt = $pdo->prepare("SELECT id FROM member_attendance WHERE member_id = ? AND attendance_date = ?");
            $checkStmt->execute([$member["id"], $today]);
            
            if ($checkStmt->fetch()) {
                $error = "Akeekkachiisa: Akka " . e($member["full_name"]) . " tiin harr'a duraan Check-In gochita ta'eera!";
            } else {
                $insert = $pdo->prepare("INSERT INTO member_attendance (member_id, attendance_date, check_in_time) VALUES (?, ?, ?)");
                $insert->execute([$member["id"], $today, $currentTime]);
                $message = "Baga Nagaan Dhufte " . e($member["full_name"]) . "! Sa'aatii: " . $currentTime . " tiin Check-In gootee jirta.";
            }
        } else {
            $error = "Dogoggora: Member Code (" . e($memberCode) . ") hin argamne!";
        }
    } else {
        $error = "Maaloo Member Code kee galchi!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member / Student Library Attendance</title>
    <style>
        body { margin:0; padding:40px 20px; font-family:Arial, sans-serif; background:#080e1b; color:#f8fafc; }
        .box { max-width:450px; margin:auto; background:#111c2e; padding:30px; border-radius:12px; border:1px solid #26374d; text-align:center; }
        h1 { color:#38bdf8; font-size:22px; margin-bottom:20px; }
        input[type="text"] { width:100%; padding:12px; margin:15px 0; border:1px solid #26374d; border-radius:6px; background:#061321; color:#fff; font-size:16px; text-align:center; box-sizing:border-box; }
        button { width:100%; padding:12px; background:#22c55e; color:#052e16; border:none; border-radius:6px; font-weight:bold; font-size:16px; cursor:pointer; }
        .success { color:#4ade80; margin-top:15px; font-weight:bold; }
        .danger { color:#f87171; margin-top:15px; font-weight:bold; }
        .link { display:inline-block; margin-top:20px; color:#38bdf8; text-decoration:none; }
    </style>
</head>
<body>
<div class="box">
    <h1>📚 Student Library Attendance</h1>
    <p style="color:#94a3b8;">Member Code (fkn: MEM001) kee galchudhaan Check-In tuqi:</p>

    <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="member_code" placeholder="Member Code (ID) Galchi..." required autofocus autocomplete="off">
        <button type="submit">Check In Now</button>
    </form>

    <a class="link" href="admin_dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>