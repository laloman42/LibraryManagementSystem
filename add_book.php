<?php
require_once "config.php";
require_admin();

$message = "";
$messageType = "error";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf()) {
        $message = "Invalid request. Refresh the page and try again.";
    } else {
        $title = trim($_POST["title"] ?? "");
        $author = trim($_POST["author"] ?? "");
        $isbn = trim($_POST["isbn"] ?? "");
        $category = trim($_POST["category"] ?? "");

        $totalCopies = filter_var(
            $_POST["total_copies"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($title === "" || $author === "") {
            $message = "Book title and author are required.";
        } elseif (
            $totalCopies === false ||
            $totalCopies < 1 ||
            $totalCopies > 100000
        ) {
            $message = "Enter a valid number of copies (1–100000).";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO books
                    (title, author, isbn, category,
                     total_copies, available_copies)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $title,
                    $author,
                    $isbn !== "" ? $isbn : null,
                    $category !== "" ? $category : null,
                    $totalCopies,
                    $totalCopies
                ]);

                $message = "Book added successfully!";
                $messageType = "success";

            } catch (PDOException $e) {
                error_log("Add book failed: " . $e->getMessage());

                if ($e->getCode() === "23000" && $isbn !== "") {
                    $message = "This ISBN may already exist. Please check it.";
                } else {
                    $message = "Unable to add the book. Please check the database.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Book | LibraryHub</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }

        .form-container {
            max-width: 650px;
            margin: 20px auto;
            padding: 30px;
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 15px;
        }

        h1 {
            color: #38bdf8;
            margin-top: 0;
        }

        p {
            color: #94a3b8;
            line-height: 1.6;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
            color: #e2e8f0;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #384c65;
            border-radius: 7px;
            background: #f8fafc;
            color: #111827;
            font-size: 15px;
        }

        button,
        .back-link {
            display: inline-block;
            margin-top: 24px;
            padding: 12px 18px;
            border: 0;
            border-radius: 7px;
            background: #38bdf8;
            color: #061321;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .back-link {
            margin-left: 8px;
            background: #26374d;
            color: #f8fafc;
        }

        .message {
            padding: 12px;
            border-radius: 7px;
            overflow-wrap: anywhere;
        }

        .success {
            background: #064e3b;
            color: #a7f3d0;
        }

        .error {
            background: #451a1a;
            color: #fecaca;
        }

        @media (max-width: 500px) {
            .form-container {
                padding: 20px;
            }

            button,
            .back-link {
                margin-left: 0;
                margin-right: 5px;
            }
        }
    </style>
</head>

<body>
    <main class="form-container">
        <h1>📚 Add New Book</h1>

        <p>
            Enter the information of the book you want to add to the library.
        </p>

        <?php if ($message !== ""): ?>
            <p class="message <?= e($messageType) ?>" role="status">
                <?= e($message) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="add_book.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label for="title">Book Title *</label>
            <input
                id="title"
                type="text"
                name="title"
                maxlength="255"
                required
            >

            <label for="author">Author *</label>
            <input
                id="author"
                type="text"
                name="author"
                maxlength="255"
                required
            >

            <label for="isbn">ISBN</label>
            <input
                id="isbn"
                type="text"
                name="isbn"
                maxlength="30"
            >

            <label for="category">Category</label>
            <input
                id="category"
                type="text"
                name="category"
                maxlength="100"
                placeholder="e.g. Computer Science"
            >

            <label for="total_copies">Total Copies *</label>
            <input
                id="total_copies"
                type="number"
                name="total_copies"
                min="1"
                max="100000"
                required
            >

            <button type="submit">Save Book</button>

            <a class="back-link" href="admin_dashboard.php">
                Back to Dashboard
            </a>
        </form>
    </main>
</body>
</html>