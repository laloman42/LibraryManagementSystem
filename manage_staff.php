<?php
require_once "config.php";

// Restrict access to authenticated Admin users only
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$msg = "";
$error = "";

// Handle form submission to add a new staff member
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_staff"])) {
    $full_name = trim($_POST["full_name"]);
    $username  = trim($_POST["username"]);
    $email     = trim($_POST["email"]);
    $phone     = trim($_POST["phone"]);
    $password  = trim($_POST["password"]);

    if (!empty($full_name) && !empty($username) && !empty($password)) {
        try {
            // Hash password using MD5
            $hashed_password = md5($password);

            $stmt = $pdo->prepare("INSERT INTO staff (full_name, username, email, phone, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $username, $email, $phone, $hashed_password]);

            $msg = "Staff member added successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields!";
    }
}

// Fetch existing staff records
$staff_list = $pdo->query("SELECT * FROM staff ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff | LibraryHub</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #0d1117; color: #c9d1d9; padding: 20px; }
        .container { max-width: 800px; margin: auto; }
        .card { background: #161b22; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #30363d; }
        h2, h3 { color: #58a6ff; }
        label { display: block; margin-top: 10px; margin-bottom: 5px; color: #8b949e; }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #30363d; background: #0d1117; color: #fff; box-sizing: border-box;
        }
        button { background-color: #238636; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; margin-top: 15px; font-weight: bold; }
        button:hover { background-color: #2ea043; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #30363d; padding: 10px; text-align: left; }
        th { background-color: #21262d; color: #58a6ff; }
        .alert-success { color: #3fb950; margin-bottom: 10px; }
        .alert-danger { color: #f85149; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="container">
    <h2>👥 Manage Library Staff</h2>

    <?php if(!empty($msg)): ?>
        <div class="alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
        <div class="alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Add Staff Form -->
    <div class="card">
        <h3>Add New Staff Member</h3>
        <form method="POST" action="">
            <label>Full Name:</label>
            <input type="text" name="full_name" placeholder="e.g. John Doe" required>

            <label>Username:</label>
            <input type="text" name="username" placeholder="e.g. johndoe123" required>

            <label>Email Address:</label>
            <input type="email" name="email" placeholder="e.g. staff@library.com">

            <label>Phone Number:</label>
            <input type="text" name="phone" placeholder="e.g. +251912345678">

            <label>Password:</label>
            <input type="password" name="password" required>

            <button type="submit" name="add_staff">Add Staff</button>
        </form>
    </div>

    <!-- Existing Staff Table -->
    <div class="card">
        <h3>Existing Staff List</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($staff_list) > 0): ?>
                    <?php foreach ($staff_list as $staff): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($staff['id']); ?></td>
                            <td><?php echo htmlspecialchars($staff['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($staff['username']); ?></td>
                            <td><?php echo htmlspecialchars($staff['email'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($staff['phone'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No staff members found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>