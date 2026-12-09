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

<div class="stats">
    <div class="stat"><div class="label">Active Assignments</div><div class="value"><?= (int)$active_a ?></div></div>
    <div class="stat"><div class="label">Open Projects</div><div class="value"><?= (int)$open ?></div></div>
    <div class="stat"><div class="label">Pending Proposals</div><div class="value"><?= (int)$pendProp ?></div></div>
    <div class="stat"><div class="label">Pending Payments</div><div class="value"><?= number_format((float)$pendPay, 2) ?></div></div>
    <div class="stat"><div class="label">Payments Completed</div><div class="value"><?= number_format((float)$paid, 2) ?></div></div>
    <div class="stat"><div class="label">Open Complaints</div><div class="value"><?= (int)$openComp ?></div></div>
</div>

<div class="card">
    <h2>Active Projects by Deadline</h2>
    <?php if (empty($lateRows)): ?>
        <div class="empty">No active projects.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Project</th><th>Client</th><th>Freelancer</th><th>Deadline</th></tr>
                <?php foreach ($lateRows as $r): ?>
                    <?php
                    $deadlineTimestamp = !empty($r['Deadline']) ? strtotime((string)$r['Deadline']) : false;
                    $deadlineDisplay = $deadlineTimestamp ? date('Y-m-d', $deadlineTimestamp) : 'N/A';
                    $over = $deadlineTimestamp && date('Y-m-d', $deadlineTimestamp) < date('Y-m-d');
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8') ?> <?php if ($over): ?><span class="badge badge-rejected">Overdue</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Complaints Needing Attention</h2>
    <?php if (empty($comps)): ?>
        <div class="empty">No open complaints.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Raised By</th><th>Date</th><th>Status</th></tr>
                <?php foreach ($comps as $r): ?>
                    <?php
                    $status = $r['Complaint_Status'];
                    $statusClass = strtolower(str_replace(' ', '-', $status));
                    $complaintDate = !empty($r['Complaint_Date']) ? date('Y-m-d', strtotime((string)$r['Complaint_Date'])) : 'N/A';
                    ?>
                    <tr>
                        <td><?= (int)$r['Complaint_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Raised_By'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($complaintDate, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <p style="margin-top: 12px"><a class="btn btn-sm" href="complaints.php">Manage Complaints</a></p>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/includes/footer.php"; ?>