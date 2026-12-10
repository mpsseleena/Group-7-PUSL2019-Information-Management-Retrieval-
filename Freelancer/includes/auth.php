<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../db.php";

if (
    !isset($_SESSION['freelancer_id']) ||
    ($_SESSION['role'] ?? '') !== 'Freelancer'
) {
    header("Location: ../login.php");
    exit();
}

$freelancerId = (int) $_SESSION['freelancer_id'];

$stmt = $conn->prepare(
    "SELECT Full_Name FROM Freelancer WHERE Freelancer_ID = ?"
);
$stmt->execute([$freelancerId]);

$freelancerName = $stmt->fetchColumn();

if (!$freelancerName) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}
?>
