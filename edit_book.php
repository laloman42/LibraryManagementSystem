<?php
require_once "config.php";
require_admin();

$message = "";
$bookId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bookId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if (!verify_csrf()) {
        $message = "Invalid request. Please refresh the page.";
    } elseif (!$bookId || $bookId < 1) {
        $message = "Invalid book ID.";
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
            $message = "Enter a valid total number of copies.";
        } else {
            try {
                $check = $pdo->prepare(
                    "SELECT COUNT(*) FROM borrowings
                     WHERE book_id = ? AND status = 'borrowed'"
                );
                $check->execute([$bookId]);
                $currentlyBorrowed = (int)$check->fetchColumn();

                if ($totalCopies < $currentlyBorrowed) {
                    $message = "Total copies cannot be less than the number currently borrowed (" .
                               $currentlyBorrowed . ").";
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE books
                         SET title = ?,
                             author = ?,
                             isbn = ?,
                             category = ?,
                             total_copies = ?,
                             available_copies = ?
                         WHERE id = ?"
                    );

                    $stmt->execute([
                        $title,
                        $author,
                        $isbn !== "" ? $isbn : null,
                        $category !== "" ? $category : null,
                        $totalCopies,
                        $totalCopies - $currentlyBorrowed,
                        $bookId
                    ]);

                    header("Location: view_books.php");
                    exit;
                }
            } catch (PDOException $e) {
                error_log("Edit book failed: " . $e->getMessage());
                $message = "Unable to update the book. Please check the data and try again.";
            }
        }
    }
}

if (!$bookId || $bookId < 1) {
    http_response_code(400);
    exit("Invalid book ID.");
}

$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    exit("Book not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Book | LibraryHub</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #080e1b;
            color: #f8fafc;
        }
        .container {
            max-width: 650px;
            margin: 20px auto;
            padding: 30px;
            background: #111c2e;
            border: 1px solid #26374d;
            border-radius: 15px;
        }
        h1 { color: #38bdf8; }
        label {
            display: block;
            margin: 18px 0 7px;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #384c65;
            border-radius: 7px;
        }
        button, .back {
            display: inline-block;
            margin-top: 22px;
            padding: 12px 18px;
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
            color: #f8fafc;
        }
        .message {
            padding: 12px;
            color: #fecaca;
            background: #451a1a;
            border-radius: 7px;
        }
    </style>
</head>
<body>
<main class="container">
    <h1>Edit Book</h1>
    <p>Update the book information below.</p>

    <?php if ($message !== ""): ?>
        <p class="message"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="post" action="edit_book.php">
        <input type="hidden" name="id" value="<?= (int)$book["id"] ?>">
        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <label for="title">Book Title *</label>
        <input id="title" name="title" maxlength="255" required
               value="<?= e($book["title"]) ?>">

        <label for="author">Author *</label>
        <input id="author" name="author" maxlength="255" required
               value="<?= e($book["author"]) ?>">

        <label for="isbn">ISBN</label>
        <input id="isbn" name="isbn" maxlength="30"
               value="<?= e($book["isbn"] ?? "") ?>">

        <label for="category">Category</label>
        <input id="category" name="category" maxlength="100"
               value="<?= e($book["category"] ?? "") ?>">

        <label for="total_copies">Total Copies *</label>
        <input id="total_copies" type="number" name="total_copies"
               min="1" max="100000" required
               value="<?= (int)$book["total_copies"] ?>">

        <button type="submit">Update Book</button>
        <a class="back" href="view_books.php">Cancel</a>
    </form>
</main>
</body>
</html>