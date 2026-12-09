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


            // FREELANCER REPORT
            case "freelancers":

                $reportTitle = "Freelancer Report";

                $columns = [
                    "Freelancer_ID" => "Freelancer ID",
                    "Full_Name" => "Freelancer Name",
                    "Email" => "Email",
                    "Location" => "Location",
                    "Experience_Years" => "Experience (Years)",
                    "Total_Assignments" => "Total Assignments",
                    "Completed_Assignments" => "Completed Assignments",
                    "Average_Rating" => "Average Rating",
                    "Total_Earnings" => "Completed Earnings (Rs.)"
                ];

                $dateCondition = addDateFilter(
                    "f.Registration_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        f.Freelancer_ID,
                        f.Full_Name,
                        f.Email,
                        f.Location,
                        f.Experience_Years,

                        (SELECT COUNT(*)
                         FROM Project_Assignment a
                         WHERE a.Freelancer_ID = f.Freelancer_ID)
                         AS Total_Assignments,

                        (SELECT COUNT(*)
                         FROM Project_Assignment a
                         WHERE a.Freelancer_ID = f.Freelancer_ID
                         AND a.Assignment_Status = 'Completed')
                         AS Completed_Assignments,

                        (SELECT CAST(AVG(CAST(r.Rating AS DECIMAL(5,2))) AS DECIMAL(5,2))
                         FROM Review r
                         INNER JOIN Project_Assignment a
                            ON a.Assignment_ID = r.Assignment_ID
                         WHERE a.Freelancer_ID = f.Freelancer_ID
                         AND r.Reviewer_Type = 'Client')
                         AS Average_Rating,

                        dbo.fn_Manager_GetFreelancerEarnings(f.Freelancer_ID)
                         AS Total_Earnings

                    FROM Freelancer f
                    WHERE 1 = 1
                    $dateCondition

                    ORDER BY Total_Earnings DESC
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Date filters are applied to freelancer registration dates. Earnings are total completed payments.";
                break;


            // CLIENT REPORT
            case "clients":

                $reportTitle = "Client Report";

                $columns = [
                    "Client_ID" => "Client ID",
                    "Organization_Name" => "Organization",
                    "Client_Name" => "Client Name",
                    "Email" => "Email",
                    "Client_Type" => "Client Type",
                    "Total_Projects" => "Total Projects",
                    "Open_Projects" => "Open Projects",
                    "Total_Spending" => "Completed Spending (Rs.)"
                ];

                $dateCondition = addDateFilter(
                    "c.Registration_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        c.Client_ID,
                        c.Organization_Name,
                        c.Client_Name,
                        c.Email,
                        c.Client_Type,

                        (SELECT COUNT(*)
                         FROM Project p
                         WHERE p.Client_ID = c.Client_ID)
                         AS Total_Projects,

                        (SELECT COUNT(*)
                         FROM Project p
                         WHERE p.Client_ID = c.Client_ID
                         AND p.Project_Status = 'Open')
                         AS Open_Projects,

                        dbo.fn_Manager_GetClientSpending(c.Client_ID)
                         AS Total_Spending

                    FROM Client c
                    WHERE 1 = 1
                    $dateCondition

                    ORDER BY Total_Spending DESC
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Date filters are applied to client registration dates. Spending includes completed payments.";
                break;


            // AI SERVICES REPORT
            case "services":

                $reportTitle = "AI Services Report";

                $columns = [
                    "Service_ID" => "Service ID",
                    "Service_Name" => "Service Name",
                    "Service_Category" => "Category",
                    "Freelancer_Count" => "Freelancers Offering Service",
                    "Average_Price" => "Average Price (Rs.)",
                    "Minimum_Price" => "Minimum Price (Rs.)",
                    "Maximum_Price" => "Maximum Price (Rs.)"
                ];

                $sql = "
                    SELECT
                        s.Service_ID,
                        s.Service_Name,
                        s.Service_Category,

                        COUNT(DISTINCT fs.Freelancer_ID)
                            AS Freelancer_Count,

                        CAST(AVG(fs.Service_Price) AS DECIMAL(12,2))
                            AS Average_Price,

                        MIN(fs.Service_Price)
                            AS Minimum_Price,

                        MAX(fs.Service_Price)
                            AS Maximum_Price

                    FROM AI_Service s
                    LEFT JOIN Freelancer_Service fs
                        ON fs.Service_ID = s.Service_ID

                    GROUP BY
                        s.Service_ID,
                        s.Service_Name,
                        s.Service_Category

                    ORDER BY Freelancer_Count DESC
                ";

                $reportRows = getReportData($conn, $sql);
                $reportNote = "This report shows how many freelancers offer each AI service and the prices they charge. Date filters do not apply to service listings.";
                break;


            // PAYMENT REPORT
            case "payments":

                $reportTitle = "Payment Report";

                $columns = [
                    "Payment_ID" => "Payment ID",
                    "Project_Title" => "Project",
                    "Freelancer_Name" => "Freelancer",
                    "Client_Name" => "Client",
                    "Amount" => "Amount (Rs.)",
                    "Payment_Method" => "Payment Method",
                    "Payment_Status" => "Payment Status",
                    "Payment_Date" => "Payment Date",
                    "Transaction_Reference" => "Transaction Reference"
                ];

                $dateCondition = addDateFilter(
                    "Payment_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        Payment_ID,
                        Project_Title,
                        Freelancer_Name,
                        Client_Name,
                        Amount,
                        Payment_Method,
                        Payment_Status,
                        Payment_Date,
                        Transaction_Reference

                    FROM vw_ManagerPaymentHistory

                    WHERE 1 = 1
                    $dateCondition

                    ORDER BY Payment_Date DESC
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Date filters are applied to payment dates.";
                break;


            // PROJECT TRENDS REPORT
            case "project_trends":

                $reportTitle = "Monthly Project Trends Report";

                $columns = [
                    "Report_Month" => "Month",
                    "Projects_Created" => "Projects Created",
                    "Completed_Projects" => "Completed Projects",
                    "Open_Projects" => "Open Projects",
                    "Total_Budget" => "Total Project Budget (Rs.)"
                ];

                $dateCondition = addDateFilter(
                    "p.Created_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        FORMAT(p.Created_Date, 'yyyy-MM') AS Report_Month,

                        COUNT(*) AS Projects_Created,

                        SUM(CASE
                            WHEN p.Project_Status = 'Completed'
                            THEN 1 ELSE 0
                        END) AS Completed_Projects,

                        SUM(CASE
                            WHEN p.Project_Status = 'Open'
                            THEN 1 ELSE 0
                        END) AS Open_Projects,

                        SUM(p.Budget) AS Total_Budget

                    FROM Project p

                    WHERE 1 = 1
                    $dateCondition

                    GROUP BY FORMAT(p.Created_Date, 'yyyy-MM')

                    ORDER BY Report_Month
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Projects are grouped by their creation month. Completion and open counts reflect their current status.";
                break;


            // REVENUE TRENDS REPORT
            case "revenue_trends":

                $reportTitle = "Monthly Revenue Trends Report";

                $columns = [
                    "Report_Month" => "Month",
                    "Total_Payments" => "Completed Payments",
                    "Total_Revenue" => "Revenue (Rs.)",
                    "Average_Payment" => "Average Payment (Rs.)"
                ];

                $dateCondition = addDateFilter(
                    "Payment_Date",
                    $dateFrom,
                    $dateTo,
                    $params
                );

                $sql = "
                    SELECT
                        FORMAT(Payment_Date, 'yyyy-MM') AS Report_Month,

                        COUNT(*) AS Total_Payments,

                        SUM(Amount) AS Total_Revenue,

                        CAST(AVG(Amount) AS DECIMAL(12,2))
                            AS Average_Payment

                    FROM vw_ManagerPaymentHistory

                    WHERE Payment_Status = 'Completed'
                    $dateCondition

                    GROUP BY FORMAT(Payment_Date, 'yyyy-MM')

                    ORDER BY Report_Month
                ";

                $reportRows = getReportData($conn, $sql, $params);
                $reportNote = "Revenue is calculated using completed payments only.";
                break;
        }


        // EXPORT REPORT AS CSV
        if ($export && $generate && empty($error)) {

            $filename = str_replace(" ", "_", strtolower($reportTitle)) . ".csv";

            header("Content-Type: text/csv; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"$filename\"");

            $output = fopen("php://output", "w");

            // UTF-8 BOM for Excel compatibility
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($output, array_values($columns));

            foreach ($reportRows as $row) {
                $csvRow = [];

                foreach ($columns as $key => $label) {
                    $csvRow[] = $row[$key] ?? "";
                }

                fputcsv($output, $csvRow);
            }

            fclose($output);
            exit;
        }

    } catch (PDOException $e) {
        $error = "Unable to generate report. " . $e->getMessage();
    }

} elseif ($generate) {
    $error = "Please select a valid report type.";
}


// Include manager layout after report processing
require_once __DIR__ . "/includes/header.php";

?>

