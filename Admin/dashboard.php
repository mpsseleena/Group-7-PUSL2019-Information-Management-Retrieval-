<?php

require_once __DIR__ . "/includes/auth.php";


$stmt = $conn->query("SELECT * FROM vw_AdminDashboardStats");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$nF = $stats['TotalFreelancers'];
$nC = $stats['TotalClients'];
$nP = $stats['TotalProjects'];
$nO = $stats['OpenProjects'];
$rev = $stats['CompletedRevenue'];
$nCo = $stats['OpenComplaints'];



// Get newest freelancers
$stmt = $conn->query("
    SELECT TOP 5
        Freelancer_ID,
        Full_Name,
        Email,
        Location,
        Registration_Date
    FROM Freelancer
    ORDER BY Registration_Date DESC, Freelancer_ID DESC
");
$recentF = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get newest clients
$stmt = $conn->query("
    SELECT TOP 5
        Client_ID,
        Organization_Name,
        Client_Name,
        Email,
        Registration_Date
    FROM Client
    ORDER BY Registration_Date DESC, Client_ID DESC
");
$recentC = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get projects grouped by status
$stmt = $conn->query("
    SELECT Project_Status, COUNT(*) AS n
    FROM Project
    GROUP BY Project_Status
");
$projectStatuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Platform overview and recent activity.';
$active = 'dashboard';

include __DIR__ . '/includes/header.php';
?>

<!-- Dashboard Statistics -->
<div class="stats">
    <div class="stat"><div class="label">Freelancers</div><div class="value"><?= (int)$nF ?></div></div>
    <div class="stat"><div class="label">Clients</div><div class="value"><?= (int)$nC ?></div></div>
    <div class="stat"><div class="label">Total Projects</div><div class="value"><?= (int)$nP ?></div></div>
    <div class="stat"><div class="label">Open Projects</div><div class="value"><?= (int)$nO ?></div></div>
    <div class="stat"><div class="label">Completed Payments</div><div class="value"><?= number_format((float)$rev, 2) ?></div></div>
    <div class="stat"><div class="label">Open Complaints</div><div class="value"><?= (int)$nCo ?></div></div>
</div>

<!-- Projects by Status -->
<div class="card">
    <h2>Projects by Status</h2>
    <?php if (empty($projectStatuses)): ?>
        <div class="empty">No projects yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Status</th><th>Projects</th><th></th></tr>
                <?php foreach ($projectStatuses as $s): ?>
                    <?php
                    $statusName = (string)$s['Project_Status'];
                    $statusClass = strtolower(str_replace(' ', '-', $statusName));
                    $statusClass = preg_replace('/[^a-z0-9_-]/', '', $statusClass);
                    $percentage = (int)$nP > 0 ? round(((int)$s['n'] / (int)$nP) * 100) : 0;
                    ?>
                    <tr>
                        <td><span class="badge badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusName, ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= (int)$s['n'] ?></td>
                        <td><div class="bar"><span style="width:<?= $percentage ?>%"></span></div></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Newest Freelancers -->
<div class="card">
    <h2>Newest Freelancers</h2>
    <?php if (empty($recentF)): ?>
        <div class="empty">No freelancers registered yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Location</th><th>Registered</th></tr>
                <?php foreach ($recentF as $r): ?>
                    <tr>
                        <td><?= (int)$r['Freelancer_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Location'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Newest Clients -->
<div class="card">
    <h2>Newest Clients</h2>
    <?php if (empty($recentC)): ?>
        <div class="empty">No clients registered yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Organization</th><th>Contact</th><th>Email</th><th>Registered</th></tr>
                <?php foreach ($recentC as $r): ?>
                    <tr>
                        <td><?= (int)$r['Client_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Client_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
