<?php
require_once "config.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$book_id = $_GET["id"] ?? "";

if (!empty($book_id)) {
    try {
        $pdo->beginTransaction();

        // 1. Foreign key checks disable gochuu
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        // 2. Borrowings history haquu
        $stmt1 = $pdo->prepare("DELETE FROM borrowings WHERE book_id = ?");
        $stmt1->execute([$book_id]);

        // 3. Kitaaba haquu
        $stmt2 = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt2->execute([$book_id]);

        // 4. Foreign key checks enable gochuu
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        $pdo->commit();
        header("Location: view_books.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Error deleting book: " . $e->getMessage());
    }
} else {
    header("Location: view_books.php");
    exit;
}
?>