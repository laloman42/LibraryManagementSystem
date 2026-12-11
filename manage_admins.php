<?php
require_once "config.php";
require_admin();

$message = "";
$messageType = "error";

// Register New Admin
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "add") {
    if (!verify_csrf()) {
        $message = "Invalid request. Please refresh and try again.";
    } else {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($username === "" || $password === "") {
            $message = "Username and password are required.";
        } elseif (strlen($username) > 100) {
            $message = "Username is too long.";
        } elseif (strlen($password) < 6) {
            $message = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirmPassword) {
            $message = "Passwords do not match.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
                $stmt->execute([$username]);
                if ((int)$stmt->fetchColumn() > 0) {
                    $message = "Username already exists. Choose another one.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insert = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
                    $insert->execute([$username, $hash]);

                    $message = "New admin account created successfully!";
                    $messageType = "success";
                }
            } catch (PDOException $e) {
                error_log("Add admin failed: " . $e->getMessage());
                $message = "Unable to create admin user.";
            }
        }
    }
}

// Delete Admin
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "delete") {
    if (!verify_csrf()) {
        $message = "Invalid request.";
    } else {
        $adminId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
        
        $stmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
        $stmt->execute([$adminId]);
        $targetAdmin = $stmt->fetchColumn();

        if ($targetAdmin === $_SESSION["admin_username"]) {
            $message = "You cannot delete your own logged-in account!";
        } else {
            $delete = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $delete->execute([$adminId]);
            $message = "Admin account deleted successfully.";
            $messageType = "success";
        }
    }
}

$admins = $pdo->query("SELECT id, username, created_at FROM admins ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Management | LibraryHub</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 25px; font-family: Arial, sans-serif; background: #080e1b; color: #f8fafc; }
        .container { max-width: 1000px; margin: auto; }
        h1, h2 { color: #38bdf8; }
        p { color: #94a3b8; }
        .top-bar { margin: 20px 0; }
        .link { display: inline-block; padding: 10px 15px; border-radius: 7px; background: #38bdf8; color: #061321; text-decoration: none; font-weight: bold; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-top: 20px; }
        .box { background: #111c2e; border: 1px solid #26374d; border-radius: 12px; padding: 25px; }
        label { display: block; margin: 15px 0 6px; }
        input { width: 100%; padding: 11px; border: 1px solid #384c65; border-radius: 7px; background: #f8fafc; color: #111827; }
        button { margin-top: 20px; padding: 12px 18px; border: 0; border-radius: 7px; background: #38bdf8; color: #061321; font-weight: bold; cursor: pointer; width: 100%; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #26374d; }
        th { color: #7dd3fc; background: #16243a; }
        .message { padding: 12px; border-radius: 7px; margin-bottom: 20px; }
        .success { background: #064e3b; color: #a7f3d0; }
        .error { background: #451a1a; color: #fecaca; }
        @media (max-width: 800px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <h1>👤 Admin / System User Management</h1>
    <p>Create new admin users or manage existing system administrator accounts.</p>

    <div class="top-bar">
        <a class="link" href="admin_dashboard.php">← Dashboard</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="grid">
        <div class="box">
            <h2>+ Add New Admin</h2>
            <form method="post" action="manage_admins.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <label for="username">Username *</label>
                <input id="username" name="username" required maxlength="100">

                <label for="password">Password * (min 6 chars)</label>
                <input id="password" type="password" name="password" required>

                <label for="confirm_password">Confirm Password *</label>
                <input id="confirm_password" type="password" name="confirm_password" required>

                <button type="submit">Create Admin Account</button>
            </form>
        </div>

        <div class="box">
            <h2>Existing Administrators</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $adm): ?>
                        <tr>
                            <td><?= (int)$adm["id"] ?></td>
                            <td>
                                <?= e($adm["username"]) ?>
                                <?php if ($adm["username"] === $_SESSION["admin_username"]): ?>
                                    <small style="color:#38bdf8;">(You)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($adm["username"] !== $_SESSION["admin_username"]): ?>
                                    <form method="post" action="manage_admins.php" style="display:inline;" onsubmit="return confirm('Delete this admin?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$adm["id"] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <button type="submit" style="background:#dc2626; color:white; border:0; padding:6px 10px; border-radius:5px; cursor:pointer; width:auto;">
                                            Delete
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:#64748b;">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>