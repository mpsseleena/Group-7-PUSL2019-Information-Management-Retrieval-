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
if ($generate && isset($reportTypes[$reportType])) {

    try {

        $params = [];

        switch ($reportType) {

            // PROJECT REPORT
            case "projects":

                $reportTitle = "Project Report";

                $columns = [
                    "Project_ID" => "Project ID",
                    "Project_Title" => "Project Title",
                    "Organization_Name" => "Client",
                    "Budget" => "Budget (Rs.)",
                    "Project_Status" => "Status",
                    "Start_Date" => "Start Date",
                    "Deadline" => "Deadline",
                    "Proposals" => "Proposals",
                    "Assigned" => "Assigned Freelancer"
                ];

                $dateCondition = addDateFilter(
                    "p.Created_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        p.Project_ID,
                        p.Project_Title,
                        c.Organization_Name,
                        p.Budget,
                        p.Project_Status,
                        p.Start_Date,
                        p.Deadline,

                        (SELECT COUNT(*)
                         FROM Proposal pr
                         WHERE pr.Project_ID = p.Project_ID) AS Proposals,

                        (SELECT TOP 1 f.Full_Name
                         FROM Project_Assignment a
                         INNER JOIN Freelancer f
                            ON f.Freelancer_ID = a.Freelancer_ID
                         WHERE a.Project_ID = p.Project_ID) AS Assigned

                    FROM Project p
                    INNER JOIN Client c
                        ON c.Client_ID = p.Client_ID

                    WHERE 1 = 1
                    $dateCondition

                    ORDER BY p.Created_Date DESC
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Date filters are applied to the project creation date.";
                break;


            
?>