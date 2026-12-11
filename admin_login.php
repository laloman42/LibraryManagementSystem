<?php
require_once "config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf()) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = $pdo->prepare(
            "SELECT id, username, password_hash
             FROM admins
             WHERE username = ?
             LIMIT 1"
        );
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify(
            $password,
            $admin["password_hash"]
        )) {
            session_regenerate_id(true);

            $_SESSION["admin_logged_in"] = true;
            $_SESSION["admin_id"] = (int)$admin["id"];
            $_SESSION["admin_username"] = $admin["username"];

            header("Location: admin_dashboard.php");
            exit;
        }

        $error = "Incorrect username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | LibraryHub</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            padding: 32px;
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 16px;
        }

        h1 {
            margin-top: 0;
            color: #38bdf8;
        }

        p {
            color: #94a3b8;
            line-height: 1.6;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 12px;
            color: #111827;
            background: #ffffff;
            border: 1px solid #64748b;
            border-radius: 7px;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            background: #38bdf8;
            color: #061321;
            font-weight: bold;
            cursor: pointer;
        }

        .error {
            padding: 10px;
            color: #fecaca;
            background: #451a1a;
            border-radius: 7px;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #7dd3fc;
        }
    </style>
</head>
<body>
    <main class="login-box">
        <h1>Admin Login</h1>
        <p>Sign in to manage your library.</p>

        <?php if ($error !== ""): ?>
            <p class="error"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" action="admin_login.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label for="username">Username</label>
            <input
                id="username"
                type="text"
                name="username"
                required
                autocomplete="username"
            >

            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >

            <button type="submit">Sign In</button>
        </form>

        <a class="back-link" href="index.php">
            ← Back to LibraryHub
        </a>
    </main>
</body>
</html>
