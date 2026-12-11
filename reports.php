<?php
require_once "config.php";
require_admin();

// Gather Comprehensive Statistics
$totalBooks = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalCopies = (int)$pdo->query("SELECT COALESCE(SUM(total_copies), 0) FROM books")->fetchColumn();
$availableCopies = (int)$pdo->query("SELECT COALESCE(SUM(available_copies), 0) FROM books")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$totalBorrowed = (int)$pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'borrowed'")->fetchColumn();
$totalReturned = (int)$pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'returned'")->fetchColumn();

// Overdue books (borrowed and due date has passed)
$stmt = $pdo->query(
    "SELECT b.id, bk.title, m.full_name, m.phone, b.due_date 
     FROM borrowings b
     JOIN books bk ON b.book_id = bk.id
     JOIN members m ON b.member_id = m.id
     WHERE b.status = 'borrowed' AND b.due_date < CURDATE()
     ORDER BY b.due_date ASC"
);
$overdueBooks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Reports & Analytics | LibraryHub</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 25px; font-family: Arial, sans-serif; background: #080e1b; color: #f8fafc; }
        .container { max-width: 1100px; margin: auto; }
        h1, h2 { color: #38bdf8; }
        p { color: #94a3b8; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .link { display: inline-block; padding: 10px 15px; border-radius: 7px; background: #38bdf8; color: #061321; text-decoration: none; font-weight: bold; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 35px;
        }
        .stat-card {
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 12px;
            padding: 22px;
        }
        .stat-card h3 { margin: 0 0 10px; color: #94a3b8; font-size: 14px; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #38bdf8; }
        
        .table-wrap {
            overflow-x: auto;
            border: 1px solid #26374d;
            border-radius: 10px;
            background: #111c2e;
            margin-top: 20px;
        }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th, td { padding: 14px; text-align: left; border-bottom: 1px solid #26374d; }
        th { color: #7dd3fc; background: #16243a; }
        tr:hover td { background: #16243a; }
        
        .alert { color: #fecaca; font-weight: bold; }
        
        @media print {
            body { background: white; color: black; }
            .link, .top-bar a, button { display: none !important; }
            .stat-card, .table-wrap { border: 1px solid #ccc; background: white; color: black; }
            th { background: #eee; color: black; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="top-bar">
        <div>
            <h1>📊 Library Reports & Analytics</h1>
            <p>Summary statistics and operational reports for the library system.</p>
        </div>
        <div>
            <a class="link" href="admin_dashboard.php">← Dashboard</a>
            <button onclick="window.print()" class="link" style="background:#22c55e; color:#052e16; border:0; cursor:pointer; margin-left:8px;">Print Report</button>
        </div>
    </div>

    <!-- Summary Statistics Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Book Titles</h3>
            <div class="number"><?= $totalBooks ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Physical Copies</h3>
            <div class="number"><?= $totalCopies ?></div>
        </div>
        <div class="stat-card">
            <h3>Available Copies</h3>
            <div class="number"><?= $availableCopies ?></div>
        </div>
        <div class="stat-card">
            <h3>Registered Members</h3>
            <div class="number"><?= $totalMembers ?></div>
        </div>
        <div class="stat-card">
            <h3>Currently Borrowed</h3>
            <div class="number" style="color: #facc15;"><?= $totalBorrowed ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Returns Recorded</h3>
            <div class="number" style="color: #4ade80;"><?= $totalReturned ?></div>
        </div>
    </div>

    <!-- Overdue Books Section -->
    <h2>⚠️ Overdue Books Report</h2>
    <p>Books whose due date has passed but have not been returned yet.</p>

    <?php if (empty($overdueBooks)): ?>
        <p style="color: #4ade80; font-weight: bold;">Great! There are no overdue books at the moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Title</th>
                        <th>Member Name</th>
                        <th>Phone</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdueBooks as $ov): ?>
                        <tr>
                            <td><?= (int)$ov["id"] ?></td>
                            <td><?= e($ov["title"]) ?></td>
                            <td><?= e($ov["full_name"]) ?></td>
                            <td><?= e($ov["phone"] ?? "—") ?></td>
                            <td class="alert"><?= e($ov["due_date"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>