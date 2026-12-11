<?php
require_once "config.php";
require_admin();

$id = (int)($_GET["id"] ?? $_POST["id"] ?? 0);

if ($id < 1) {
    exit("Invalid member ID.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf()) {
        $message = "Invalid request. Please refresh the page.";
    } else {
        $fullName = trim($_POST["full_name"] ?? "");
        $memberCode = trim($_POST["member_code"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");

        if ($fullName === "" || $memberCode === "") {
            $message = "Full name and member code are required.";
        } elseif (
            strlen($fullName) > 255 ||
            strlen($memberCode) > 30 ||
            strlen($email) > 255 ||
            strlen($phone) > 30
        ) {
            $message = "One or more fields are too long.";
        } elseif (
            $email !== "" &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $message = "Enter a valid email address.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE members
                     SET full_name = ?,
                         member_code = ?,
                         email = ?,
                         phone = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $fullName,
                    $memberCode,
                    $email !== "" ? $email : null,
                    $phone !== "" ? $phone : null,
                    $id
                ]);

                header("Location: view_members.php");
                exit;
            } catch (PDOException $e) {
                error_log("Edit member failed: " . $e->getMessage());

                if ($e->getCode() === "23000") {
                    $message = "This member code or email may already be in use.";
                } else {
                    $message = "Unable to update this member.";
                }
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    http_response_code(404);
    exit("Member not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $message !== "") {
    $member["full_name"] = $fullName ?? $member["full_name"];
    $member["member_code"] = $memberCode ?? $member["member_code"];
    $member["email"] = $email ?? $member["email"];
    $member["phone"] = $phone ?? $member["phone"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Member | LibraryHub</title>
    <style>
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }
        .box {
            max-width: 600px;
            margin: 20px auto;
            padding: 28px;
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 14px;
        }
        h1 { color: #38bdf8; }
        label { display: block; margin: 17px 0 7px; }
        input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border-radius: 7px;
            border: 1px solid #64748b;
        }
        button, .back {
            display: inline-block;
            margin-top: 22px;
            padding: 12px 17px;
            border: 0;
            border-radius: 7px;
            background: #38bdf8;
            color: #061321;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }
        .back {
            margin-left: 8px;
            background: #26374d;
            color: white;
        }
        .error {
            padding: 10px;
            border-radius: 7px;
            background: #451a1a;
            color: #fecaca;
        }
    </style>
</head>
<body>
<main class="box">
    <h1>Edit Member</h1>

    <?php if ($message !== ""): ?>
        <p class="error"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="post" action="edit_member.php">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <label for="full_name">Full Name *</label>
        <input id="full_name" name="full_name" maxlength="255"
               required value="<?= e($member["full_name"]) ?>">

        <label for="member_code">Member Code *</label>
        <input id="member_code" name="member_code" maxlength="30"
               required value="<?= e($member["member_code"]) ?>">

        <label for="email">Email</label>
        <input id="email" type="email" name="email" maxlength="255"
               value="<?= e($member["email"] ?? "") ?>">

        <label for="phone">Phone</label>
        <input id="phone" type="tel" name="phone" maxlength="30"
               value="<?= e($member["phone"] ?? "") ?>">

        <button type="submit">Update Member</button>
        <a class="back" href="view_members.php">Cancel</a>
    </form>
</main>
</body>
</html>