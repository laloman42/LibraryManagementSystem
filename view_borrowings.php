<?php
require_once "config.php";

// Admin ykn Staff ta'uu mirkaneessuu
if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["staff_id"])) {
    header("Location: staff_login.php");
    exit;
}

// Query: Books, Members, fi Staff JOIN gochuun tarreessuu
// 'ORDER BY bw.id DESC' fayyadamneera akka column issue_date/borrow_date error hin uumneef
$stmt = $pdo->query("SELECT bw.*, 
                            b.title AS book_title, 
                            m.full_name AS member_name, 
                            s.full_name AS staff_name 
                     FROM borrowings bw 
                     JOIN books b ON bw.book_id = b.id 
                     JOIN members m ON bw.member_id = m.id 
                     LEFT JOIN staff s ON bw.issued_by = s.id 
                     ORDER BY bw.id DESC");
$borrowings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Borrowed Books | Library System</title>
    <style>
        body { 
            margin: 0; 
            padding: 25px; 
            font-family: Arial, sans-serif; 
            background: #080e1b; 
            color: #f8fafc; 
        }
        .container { 
            max-width: 1100px; 
            margin: auto; 
        }
        h1 { 
            color: #38bdf8; 
            margin-top: 10px;
        }
        .table-wrap { 
            overflow-x: auto; 
            border: 1px solid #26374d; 
            border-radius: 10px; 
            background: #111c2e; 
            margin-top: 20px; 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        th, td { 
            padding: 14px; 
            text-align: left; 
            border-bottom: 1px solid #26374d; 
        }
        th { 
            color: #7dd3fc; 
            background: #16243a; 
            font-size: 14px;
            text-transform: uppercase;
        }
        tr:hover {
            background-color: #1a2a42;
        }
        .btn-back { 
            display: inline-block; 
            padding: 10px 16px; 
            border-radius: 6px; 
            background: #38bdf8; 
            color: #061321; 
            text-decoration: none; 
            font-weight: bold; 
            transition: 0.2s;
        }
        .btn-back:hover {
            background: #0284c7;
            color: #ffffff;
        }
        .badge-issued { 
            padding: 5px 10px; 
            border-radius: 4px; 
            font-size: 12px; 
            font-weight: bold; 
            background: #f59e0b; 
            color: #451a03; 
        }
        .badge-returned { 
            padding: 5px 10px; 
            border-radius: 4px; 
            font-size: 12px; 
            font-weight: bold; 
            background: #22c55e; 
            color: #052e16; 
        }
        .staff-tag {
            color: #38bdf8;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="container">
    <a class="btn-back" href="<?= isset($_SESSION['admin_id']) ? 'admin_dashboard.php' : 'staff_dashboard.php' ?>">← Back to Dashboard</a>
    <h1>📚 Borrowed Books & Staff Activity Logs</h1>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Book Title</th>
                    <th>Member (Barataa)</th>
                    <th>Issued By (Hojjataa)</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($borrowings) > 0): ?>
                    <?php foreach ($borrowings as $row): ?>
                        <tr>
                            <td>#<?= e($row["id"]) ?></td>
                            <td><strong><?= e($row["book_title"]) ?></strong></td>
                            <td><?= e($row["member_name"]) ?></td>
                            <td>
                                <span class="staff-tag">
                                    <?= e($row["staff_name"] ?? "Admin/System") ?>
                                </span>
                            </td>
                            <td><?= e($row["issue_date"] ?? $row["borrow_date"] ?? "N/A") ?></td>
                            <td><?= e($row["due_date"] ?? "N/A") ?></td>
                            <td>
                                <span class="<?= ($row["status"] ?? '') === 'Issued' ? 'badge-issued' : 'badge-returned' ?>">
                                    <?= e($row["status"] ?? 'Unknown') ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center; color:#64748b; padding: 25px;">
                            No borrowing records found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>