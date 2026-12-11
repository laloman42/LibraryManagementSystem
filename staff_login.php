<?php
require_once "config.php";

$error = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate the submitted form
    if (!verify_csrf()) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $username = trim($_POST["username"] ?? "");

        // Do not trim passwords; spaces may be part of a password.
        $password = (string)($_POST["password"] ?? "");

        if ($username === "" || $password === "") {
            $error = "Please fill in all required fields!";
        } else {
            try {
                // Find the staff account
                $stmt = $pdo->prepare(
                    "SELECT id, full_name, username, password
                     FROM staff
                     WHERE username = ?
                     LIMIT 1"
                );

                $stmt->execute([$username]);
                $staff = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$staff) {
                    $error = "Username not found in database!";
                } else {
                    $storedPassword = (string)($staff["password"] ?? "");
                    $passwordValid = false;
                    $upgradePassword = false;

                    if ($storedPassword !== "") {

                        // 1. Modern PHP password hash
                        if (password_verify($password, $storedPassword)) {
                            $passwordValid = true;

                            if (
                                password_needs_rehash(
                                    $storedPassword,
                                    PASSWORD_DEFAULT
                                )
                            ) {
                                $upgradePassword = true;
                            }
                        }

                        // 2. Legacy MD5 password hash (32 hexadecimal chars)
                        elseif (
                            preg_match(
                                '/^[a-f0-9]{32}$/i',
                                $storedPassword
                            ) &&
                            hash_equals(
                                strtolower($storedPassword),
                                md5($password)
                            )
                        ) {
                            $passwordValid = true;
                            $upgradePassword = true;
                        }

                        // 3. Legacy plain-text password
                        elseif (
                            hash_equals($storedPassword, $password)
                        ) {
                            $passwordValid = true;
                            $upgradePassword = true;
                        }
                    }

                    if ($passwordValid) {

                        /*
                         * Upgrade old MD5/plain-text passwords to a
                         * modern PHP password hash after successful login.
                         */
                        if ($upgradePassword) {
                            $newHash = password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            );

                            try {
                                $update = $pdo->prepare(
                                    "UPDATE staff
                                     SET password = ?
                                     WHERE id = ?"
                                );

                                $update->execute([
                                    $newHash,
                                    $staff["id"]
                                ]);
                            } catch (PDOException $upgradeError) {
                                // Do not expose database details to the user.
                                // Log the problem for troubleshooting.
                                error_log(
                                    "Staff password upgrade failed: " .
                                    $upgradeError->getMessage()
                                );
                            }
                        }

                        // Start an authenticated staff session
                        session_regenerate_id(true);

                       $_SESSION["staff_id"] = (int)$staff["id"];
$_SESSION["staff_username"] = $staff["username"];
$_SESSION["staff_name"] = $staff["full_name"] ?? $staff["username"];

header("Location: staff_dashboard.php");
exit;

                    } else {
                        $error = "Invalid password! Please check your credentials.";
                    }
                }

            } catch (PDOException $e) {
                error_log("Staff login database error: " . $e->getMessage());

                $error = "A database error occurred. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Login | LibraryHub</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #0d1117;
            color: #c9d1d9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 515px;
            background: #161b22;
            padding: 35px;
            border-radius: 12px;
            border: 1px solid #30363d;
        }

        h2 {
            color: #58a6ff;
            text-align: center;
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
            color: #c9d1d9;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 14px;
            border-radius: 7px;
            border: 1px solid #30363d;
            background: #0d1117;
            color: #fff;
            font-size: 15px;
        }

        input:focus {
            outline: 2px solid #58a6ff;
            border-color: #58a6ff;
        }

        .btn-login {
            width: 100%;
            margin-top: 26px;
            background-color: #239a3b;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
        }

        .btn-login:hover {
            background-color: #2ea043;
        }

        .alert-danger {
            color: #ff7b72;
            background: #2d1517;
            border: 1px solid #6e2528;
            text-align: center;
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 7px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        @media (max-width: 480px) {
            .container {
                padding: 24px;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        <h2>👤 Staff Login</h2>

        <?php if ($error !== ""): ?>
            <div class="alert-danger">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="staff_login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    csrf_token(),
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
            >

            <label for="username">Username:</label>

            <input
                id="username"
                type="text"
                name="username"
                value="<?= htmlspecialchars(
                    $username,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                autocomplete="username"
                required
                autofocus
            >

            <label for="password">Password:</label>

            <input
                id="password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="btn-login">
                Login
            </button>
        </form>
    </main>
</body>
</html>