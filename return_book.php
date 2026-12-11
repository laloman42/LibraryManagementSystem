<?php
require_once "config.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_borrowings.php");
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    exit("Invalid request.");
}

$borrowId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$borrowId || $borrowId < 1) {
    exit("Invalid borrowing ID.");
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT book_id, due_date, status FROM borrowings WHERE id = ? FOR UPDATE");
    $stmt->execute([$borrowId]);
    $borrow = $stmt->fetch();

    if ($borrow && $borrow["status"] === "borrowed") {
        $dueDate = new DateTimeImmutable($borrow["due_date"]);
        $today = new DateTimeImmutable(date("Y-m-d"));

        $fineAmount = 0.00;
        $fineRatePerDay = 5.00; // Fakeenyaf: Guyyaatti Qarshii 5.00 ETB

        if ($today > $dueDate) {
            $daysOverdue = $today->diff($dueDate)->days;
            $fineAmount = $daysOverdue * $fineRatePerDay;
        }

        // Update borrowing record with fine and returned status
        $update = $pdo->prepare(
            "UPDATE borrowings 
             SET status = 'returned', returned_at = NOW(), fine_amount = ? 
             WHERE id = ?"
        );
        $update->execute([$fineAmount, $borrowId]);

        // Restore available copies count
        $restore = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
        $restore->execute([$borrow["book_id"]]);

        $pdo->commit();
    } else {
        $pdo->rollBack();
    }

    header("Location: view_borrowings.php");
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Return book failed: " . $e->getMessage());
    http_response_code(500);
    exit("Failed to process book return.");
}