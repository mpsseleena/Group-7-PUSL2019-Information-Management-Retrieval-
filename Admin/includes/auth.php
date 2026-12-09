<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../db.php";


if (
    !isset($_SESSION["admin_id"]) ||
    ($_SESSION["role"] ?? "") !== "Admin"
) {
    header("Location: ../admin-manager-login.php");
    exit();
}

$adminId = (int)$_SESSION["admin_id"];


$sql = "
    SELECT Full_Name, Role
    FROM Admin
    WHERE Admin_ID = ?
";

$stmt = $conn->prepare($sql);
$stmt->execute([$adminId]);

$admin = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$admin) {
    session_unset();
    session_destroy();

    header("Location: ../admin-manager-login.php");
    exit();
}

$adminName = $admin["Full_Name"];


$admin_id = $adminId;
$admin_name = $adminName;

?>
