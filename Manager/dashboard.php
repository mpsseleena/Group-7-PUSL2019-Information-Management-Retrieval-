<?php

require_once __DIR__ . "/includes/auth.php";

$stmt = $conn->query("SELECT * FROM vw_ManagerDashboardStats");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$active_a = $stats['ActiveAssignments'];
$open = $stats['OpenProjects'];
$pendProp = $stats['PendingProposals'];
$pendPay = $stats['PendingPayments'];
$paid = $stats['CompletedPayments'];
$openComp = $stats['OpenComplaints'];
$stmt = $conn->query("
    SELECT TOP 5 p.Project_Title, p.Deadline, f.Full_Name, c.Organization_Name
    FROM Project_Assignment a
    JOIN Project p ON p.Project_ID = a.Project_ID
    JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
    JOIN Client c ON c.Client_ID = p.Client_ID
    WHERE a.Assignment_Status = 'Active' AND p.Deadline IS NOT NULL
    ORDER BY p.Deadline ASC
");
$lateRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("
    SELECT TOP 5 c.Complaint_ID, c.Raised_By, c.Complaint_Date, c.Complaint_Status, p.Project_Title
    FROM Complaint c
    JOIN Project_Assignment a ON a.Assignment_ID = c.Assignment_ID
    JOIN Project p ON p.Project_ID = a.Project_ID
    WHERE c.Complaint_Status IN ('Pending', 'Under Review')
    ORDER BY c.Complaint_Date DESC, c.Complaint_ID DESC
");
$comps = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Manager Dashboard";
$pageSubtitle = "Daily overview of projects, payments and complaints.";
$active = "dashboard";

include __DIR__ . "/includes/header.php";
?>



<?php include __DIR__ . "/includes/footer.php"; ?>