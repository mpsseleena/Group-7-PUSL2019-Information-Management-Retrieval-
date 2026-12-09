<?php

require_once __DIR__ . "/includes/auth.php";

$pageTitle = "Reports";
$pageSubtitle = "Generate and analyse platform performance reports";
$active = "reports";

$reportTypes = [
    "projects" => "Project Report",
    "freelancers" => "Freelancer Report",
    "clients" => "Client Report",
    "services" => "AI Services Report",
    "payments" => "Payment Report",
    "project_trends" => "Project Trends Report",
    "revenue_trends" => "Revenue Trends Report"
];

$reportType = $_GET["report_type"] ?? "projects";
$dateFrom = $_GET["date_from"] ?? "";
$dateTo = $_GET["date_to"] ?? "";
$generate = isset($_GET["generate"]);
$export = isset($_GET["export"]);

$columns = [];
$reportRows = [];
$reportTitle = "";
$error = "";
$reportNote = "";

function getReportData($conn, $sql, $params = [])
{
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addDateFilter($column, $dateFrom, $dateTo, &$params)
{
    $condition = "";

    if ($dateFrom !== "") {
        $condition .= " AND CAST($column AS DATE) >= ?";
        $params[] = $dateFrom;
    }

    if ($dateTo !== "") {
        $condition .= " AND CAST($column AS DATE) <= ?";
        $params[] = $dateTo;
    }

    return $condition;
}

?>