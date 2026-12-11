<?php
require_once "config.php";
require_admin();

$stmt = $pdo->query(
    "SELECT ma.*, m.full_name, m.member_code 
     FROM member_attendance ma 
     JOIN members m ON ma.member_id = m.id 
     ORDER BY ma.attendance_date DESC, ma.check_in_time DESC"
);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Attendance Logs | LibraryHub</title>
    <style>
        body { margin:0; padding:25px; font-family:Arial, sans-serif; background:#080e1b; color:#f8fafc; }
        .container { max-width:900px; margin:auto; }
        h1 { color:#38bdf8; }
        .table-wrap { overflow-x:auto; border:1px solid #26374d; border-radius:10px; background:#111c2e; margin-top:20px; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:14px; text-align:left; border-bottom:1px solid #26374d; }
        th { color:#7dd3fc; background:#16243a; }
        .link { display:inline-block; padding:10px 15px; border-radius:6px; background:#38bdf8; color:#061321; text-decoration:none; font-weight:bold; }
    </style>
</head>
<body>
<div class="container">
    <h1>📋 Student/Member Attendance Logs</h1>
    <a class="link" href="admin_dashboard.php">← Dashboard</a>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Member Code</th>
                    <th>Full Name</th>
                    <th>Check In Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $row): ?>
                    <tr>
                        <td><?= e($row["attendance_date"]) ?></td>
                        <td><?= e($row["member_code"]) ?></td>
                        <td><?= e($row["full_name"]) ?></td>
                        <td><?= e($row["check_in_time"]) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>