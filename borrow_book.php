<?php
require_once "config.php";

// Restrict access to authenticated users
if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["borrow_book"])) {
    $member_id   = (int)$_POST["member_id"];
    $book_id     = (int)$_POST["book_id"];
    $issued_by   = (int)$_POST["issued_by"];
    $borrow_date = date("Y-m-d");
    $due_date    = !empty($_POST["due_date"]) ? $_POST["due_date"] : date("Y-m-d", strtotime("+14 days"));

    if ($member_id > 0 && $book_id > 0 && $issued_by > 0) {
        try {
            // Check available copies
            $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = ?");
            $stmt->execute([$book_id]);
            $book = $stmt->fetch();

            if ($book && $book["available_copies"] > 0) {
                // Begin database transaction
                $pdo->beginTransaction();

                // Insert into borrowings table including issued_by and due_date
                $insertStmt = $pdo->prepare("INSERT INTO borrowings (member_id, book_id, borrow_date, due_date, issued_by, status) VALUES (?, ?, ?, ?, ?, 'borrowed')");
                $insertStmt->execute([$member_id, $book_id, $borrow_date, $due_date, $issued_by]);

                // Update available copies in books table (-1)
                $updateStmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                $updateStmt->execute([$book_id]);

                // Commit transaction
                $pdo->commit();

                $msg = "Book issued successfully!";
            } else {
                $error = "This book is currently out of stock!";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Database Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields (Member, Book, and Issued By)!";
    }
}

// Fetch active members, available books, and staff/admins for 'issued_by'
$members = $pdo->query("SELECT id, full_name, member_code FROM members ORDER BY full_name ASC")->fetchAll();
$books   = $pdo->query("SELECT id, title, available_copies FROM books WHERE available_copies > 0 ORDER BY title ASC")->fetchAll();
$staffs  = $pdo->query("SELECT id, username FROM admins UNION SELECT id, username FROM staff")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrow Book | LibraryHub</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #0d1117; color: #c9d1d9; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: #161b22; padding: 30px; border-radius: 8px; border: 1px solid #30363d; }
        h2 { color: #58a6ff; margin-bottom: 5px; }
        label { display: block; margin-top: 15px; margin-bottom: 5px; color: #c9d1d9; font-weight: bold; }
        select, input[type="date"] { width: 100%; padding: 12px; border-radius: 6px; border: 1px solid #30363d; background: #0d1117; color: #fff; box-sizing: border-box; font-size: 14px; }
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
    <h2>📖 Issue / Borrow Book</h2>
    <p>Select a member and a book to register a borrowing transaction.</p>

    <?php if(!empty($msg)): ?>
        <div class="alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
        <div class="alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Select Member *</label>
        <select name="member_id" required>
            <option value="">-- Select Member --</option>
            <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?> (<?= htmlspecialchars($m['member_code']) ?>)</option>
            <?php endforeach; ?>
        </select>

        <label>Select Book *</label>
        <select name="book_id" required>
            <option value="">-- Select Book --</option>
            <?php foreach ($books as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?> (Copies: <?= $b['available_copies'] ?>)</option>
            <?php endforeach; ?>
        </select>

        <label>Issued By (Staff/Admin) *</label>
        <select name="issued_by" required>
            <option value="">-- Select Issuer --</option>
            <?php foreach ($staffs as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['username']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Due Date *</label>
        <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>

        <div class="btn-group">
            <button type="submit" name="borrow_book" class="btn-submit">Issue Book</button>
            <a href="admin_dashboard.php" class="btn-dashboard">Dashboard</a>
        </div>
    </form>
</div>

</body>
</html>