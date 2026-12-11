<?php
require_once "config.php";
require_admin(); // Admin privileges required

// Fetch attendance records joined with the staff table
$stmt = $pdo->query(
    "SELECT a.*, s.full_name, s.username 
     FROM attendance a 
     JOIN staff s ON a.staff_id = s.id 
     ORDER BY a.attendance_date DESC, a.check_in_time DESC"
);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Attendance Logs | LibraryHub</title>
    <style>
        body { margin:0; padding:25px; font-family:Arial, sans-serif; background:#080e1b; color:#f8fafc; }
        .container { max-width:1000px; margin:auto; }
        h1 { color:#38bdf8; }
        .table-wrap { overflow-x:auto; border:1px solid #26374d; border-radius:10px; background:#111c2e; margin-top:20px; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:14px; text-align:left; border-bottom:1px solid #26374d; }
        th { color:#7dd3fc; background:#16243a; }
        .link { display:inline-block; padding:10px 15px; border-radius:6px; background:#38bdf8; color:#061321; text-decoration:none; font-weight:bold; }
        .badge { padding:4px 8px; border-radius:4px; font-size:12px; font-weight:bold; background:#22c55e; color:#052e16; }
    </style>
</head>
<body>
<div class="container">
    <a class="link" href="admin_dashboard.php">← Dashboard</a>
    <h1>📋 Staff Attendance Reports</h1>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Staff Name</th>
                    <th>Username</th>
                    <th>Check In Time</th>
                    <th>Check Out Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) > 0): ?>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td><?= e($row["attendance_date"]) ?></td>
                            <td><strong><?= e($row["full_name"]) ?></strong></td>
                            <td><?= e($row["username"]) ?></td>
                            <td><?= e($row["check_in_time"] ?? '-') ?></td>
                            <td><?= e($row["check_out_time"] ?? '-') ?></td>
                            <td><span class="badge"><?= e($row["status"]) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; color:#64748b;">No attendance logs found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>