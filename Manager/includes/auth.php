<?php
session_start();

require_once __DIR__ . "/../../db.php";

if (
    !isset($_SESSION["manager_id"]) ||
    ($_SESSION["role"] ?? "") !== "Manager"
) {
    header("Location: ../admin-manager-login.php");
    exit();
}

$managerId = (int) $_SESSION["manager_id"];

$stmt = $conn->prepare("
    SELECT Full_Name, Email, Role
    FROM Manager
    WHERE Manager_ID = ?
");

$stmt->execute([$managerId]);

$manager = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$manager) {
    session_unset();
    session_destroy();

    header("Location: ../admin-manager-login.php");
    exit();
}

$managerName = $manager["Full_Name"];
?>