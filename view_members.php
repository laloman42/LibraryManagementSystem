<?php
require_once "config.php";
require_admin();

// Search and Pagination settings for Members
$search = trim($_GET["search"] ?? "");
$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10; // Members per page
$offset = ($page - 1) * $limit;

try {
    if ($search !== "") {
        $searchTerm = "%" . $search . "%";
        
        // Count total matching members for pagination
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM members 
             WHERE full_name LIKE ? OR member_code LIKE ? OR email LIKE ? OR phone LIKE ?"
        );
        $countStmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $totalMembers = (int)$countStmt->fetchColumn();

        // Fetch matching members with limit and offset
        $stmt = $pdo->prepare(
            "SELECT id, full_name, email, phone, member_code, created_at 
             FROM members 
             WHERE full_name LIKE ? OR member_code LIKE ? OR email LIKE ? OR phone LIKE ?
             ORDER BY id DESC LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(2, $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(3, $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(4, $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(5, $limit, PDO::PARAM_INT);
        $stmt->bindValue(6, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $members = $stmt->fetchAll();
    } else {
        // Count total members
        $totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();

        // Fetch members with limit and offset
        $stmt = $pdo->prepare(
            "SELECT id, full_name, email, phone, member_code, created_at 
             FROM members 
             ORDER BY id DESC LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $members = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("View members failed: " . $e->getMessage());
    $members = [];
    $totalMembers = 0;
}

$totalPages = max(1, ceil($totalMembers / $limit));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Members | LibraryHub</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }
        .container { max-width: 1200px; margin: auto; }
        h1 { color: #38bdf8; }
        p { color: #94a3b8; }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin: 22px 0;
        }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .link, button.search-btn {
            display: inline-block;
            padding: 11px 15px;
            border-radius: 7px;
            background: #38bdf8;
            color: #061321;
            text-decoration: none;
            font-weight: bold;
            border: 0;
            cursor: pointer;
        }
        .search-form {
            display: flex;
            gap: 8px;
        }
        .search-form input {
            padding: 10px 12px;
            border-radius: 7px;
            border: 1px solid #384c65;
            background: #111c2e;
            color: #f8fafc;
            width: 250px;
        }
        .table-wrap {
            overflow-x: auto;
            border: 1px solid #26374d;
            border-radius: 10px;
            background: #111c2e;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            min-width: 850px;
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
        }
        tr:hover td {
            background: #16243a;
        }
        .empty {
            padding: 30px;
            text-align: center;
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 8px;
            color: #94a3b8;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
        }
        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 6px;
            background: #111c2e;
            border: 1px solid #26374d;
            color: #38bdf8;
            text-decoration: none;
            font-weight: bold;
        }
        .pagination span.current {
            background: #38bdf8;
            color: #061321;
            border-color: #38bdf8;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>👥 Library Members</h1>
    <p>Search, view, edit, or manage all registered library members.</p>

    <div class="top-bar">
        <div class="actions">
            <a class="link" href="admin_dashboard.php">← Dashboard</a>
            <a class="link" href="add_member.php">+ Register Member</a>
        </div>

        <form class="search-form" method="get" action="view_members.php">
            <input type="text" name="search" placeholder="Search name, code, email..." value="<?= e($search) ?>">
            <button type="submit" class="search-btn">Search</button>
            <?php if ($search !== ""): ?>
                <a class="link" style="background:#26374d; color:#f8fafc;" href="view_members.php">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($members)): ?>
        <div class="empty">
            No members found<?= $search !== "" ? " matching \"" . e($search) . "\"" : "" ?>.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Member Code</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Registered Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td><?= (int)$member["id"] ?></td>
                            <td><?= e($member["full_name"]) ?></td>
                            <td><?= e($member["member_code"]) ?></td>
                            <td><?= e($member["email"] ?? "—") ?></td>
                            <td><?= e($member["phone"] ?? "—") ?></td>
                            <td><?= e($member["created_at"] ?? "—") ?></td>
                            <td>
                                <a href="edit_member.php?id=<?= (int)$member['id'] ?>"
                                   style="color:#38bdf8; margin-right:12px; text-decoration:none; font-weight:bold;">
                                    Edit
                                </a>

                                <form method="post" action="delete_member.php"
                                      style="display:inline;"
                                      onsubmit="return confirm('Delete this member?');">
                                    <input type="hidden" name="id" value="<?= (int)$member['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <button type="submit"
                                            style="background:#dc2626; color:white; border:0;
                                                   padding:6px 10px; border-radius:5px; cursor:pointer;">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="view_members.php?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>