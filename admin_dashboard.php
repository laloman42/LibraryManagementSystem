<?php
require_once "config.php";
require_admin();

$totalBooks = (int)$pdo->query(
    "SELECT COUNT(*) FROM books"
)->fetchColumn();

$totalMembers = (int)$pdo->query(
    "SELECT COUNT(*) FROM members"
)->fetchColumn();

$totalBorrowed = (int)$pdo->query(
    "SELECT COUNT(*) FROM borrowings
     WHERE status = 'borrowed'"
)->fetchColumn();

$availableCopies = (int)$pdo->query(
    "SELECT COALESCE(SUM(available_copies), 0) FROM books"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | LibraryHub</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }

        header {
            padding: 22px 6%;
            background: #111c2e;
            border-bottom: 1px solid #26374d;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        h1, h2 {
            color: #38bdf8;
        }

        main {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .card {
            padding: 24px;
            border: 1px solid #26374d;
            border-radius: 12px;
            background: #111c2e;
        }

        .number {
            color: #38bdf8;
            font-size: 32px;
            font-weight: bold;
        }

        a {
            color: #7dd3fc;
        }

        .logout {
            padding: 10px 14px;
            border-radius: 7px;
            background: #38bdf8;
            color: #061321;
            text-decoration: none;
            font-weight: bold;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .menu-card {
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 12px;
            padding: 24px;
            transition: border-color 0.2s;
        }

        .menu-card:hover {
            border-color: #38bdf8;
        }

        .menu-card h3 {
            color: #7dd3fc;
            margin-top: 0;
            font-size: 20px;
        }

        .menu-card p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.5;
        }

        .btn-link {
            display: inline-block;
            margin-top: 12px;
            margin-right: 8px;
            padding: 10px 15px;
            border-radius: 6px;
            background: #38bdf8;
            color: #061321;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
        }

        .btn-link.secondary {
            background: #26374d;
            color: #f8fafc;
        }

        @media (max-width: 700px) {
            .cards {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    <header>
        <div>
            <strong>LibraryHub</strong>
            <div>Administrator: <?= e($_SESSION["admin_username"] ?? "") ?></div>
        </div>

        <a class="logout" href="logout.php">Log Out</a>
    </header>

    <main>
        <h1>Admin Dashboard</h1>
        <p>Welcome to your Library Management System.</p>

        <!-- Statistics Cards -->
        <div class="cards">
            <section class="card">
                <p>Total Book Titles</p>
                <div class="number"><?= $totalBooks ?></div>
            </section>

            <section class="card">
                <p>Available Copies</p>
                <div class="number"><?= $availableCopies ?></div>
            </section>

            <section class="card">
                <p>Library Members</p>
                <div class="number"><?= $totalMembers ?></div>
            </section>

            <section class="card">
                <p>Books Borrowed</p>
                <div class="number"><?= $totalBorrowed ?></div>
            </section>
        </div>

        <h2>Library Management Modules</h2>
        
        <!-- Management Sections -->
        <div class="menu-grid">
            <div class="menu-card">
                <h3>📚 Book Management</h3>
                <p>View book catalog, add new books, edit details, or remove records.</p>
                <a href="view_books.php" class="btn-link">View Books</a>
                <a href="add_book.php" class="btn-link secondary">+ Add Book</a>
            </div>

            <div class="menu-card">
                <h3>👥 Member Management</h3>
                <p>Register new library members, view list, and update details.</p>
                <a href="view_members.php" class="btn-link">View Members</a>
                <a href="add_member.php" class="btn-link secondary">+ Register Member</a>
            </div>

            <div class="menu-card">
                <h3>🔄 Borrowing & Return</h3>
                <p>Issue books to registered members and track history or returns.</p>
                <a href="borrow_book.php" class="btn-link">📖 Borrow Book</a>
               
            </div>

            <div class="menu-card">
                <h3>⚙️ Admin Management</h3>
                <p>Manage system administrator accounts and add new users securely.</p>
                <a href="manage_admins.php" class="btn-link">Manage Admins</a>
            </div>

            <div class="menu-card">
                <h3>📈 Reports & Analytics</h3>
                <p>View comprehensive system statistics, inventory, and overdue book alerts.</p>
                <a href="reports.php" class="btn-link">View Reports</a>
				</div>
				<!-- Staff Attendance Management Card (For Admin Only) -->
<div class="card">
    <h2>🕒 Staff Attendance Reports</h2>
    <p>Monitor and view daily check-in and check-out logs of all staff members.</p>
    <a href="view_attendance.php" class="btn">📋 View Staff Logs</a>
</div>
			<!-- Manage Staff Card -->
<div class="card">
    <h2>👥 Staff Management</h2>
    <p>Register and manage regular library staff (Librarians).</p>
    <a href="manage_staff.php" class="btn">+ Manage Staff</a>
</div>
			<div class="card">
    <h2>📚 Book Borrowing Logs</h2>
    <p>View history of borrowed books, which member took them, and which staff processed it.</p>
    <a href="view_borrowings.php" class="btn">📋 View Borrowing Logs</a>
</div>
        </div>

        <p style="margin-top: 30px;"><a href="index.php">View Library Homepage</a></p>
    </main>
</body>
</html>