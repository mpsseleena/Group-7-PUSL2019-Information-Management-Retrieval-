
<?php

session_start();

require_once __DIR__ . "/../../db.php";

// Check Client login
if (!isset($_SESSION["client_id"]) || ($_SESSION["role"] ?? "") !== "Client") {
    header("Location: ../login.php");
    exit();
}

// Get logged-in Client ID
$client_id = $_SESSION["client_id"];

?>
