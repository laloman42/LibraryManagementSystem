<?php
require_once "config.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$member_id = $_GET["id"] ?? "";

if (!empty($member_id)) {
    try {
        $pdo->beginTransaction();

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        $stmt1 = $pdo->prepare("DELETE FROM borrowings WHERE member_id = ?");
        $stmt1->execute([$member_id]);

        $stmt2 = $pdo->prepare("DELETE FROM members WHERE id = ?");
        $stmt2->execute([$member_id]);

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        $pdo->commit();
        header("Location: view_members.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Error deleting member: " . $e->getMessage());
    }
} else {
    header("Location: view_members.php");
    exit;
}
?>