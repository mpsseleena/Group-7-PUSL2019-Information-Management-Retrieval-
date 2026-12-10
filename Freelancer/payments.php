<?php
require_once 'includes/auth.php';

$stmt = $conn->prepare("SELECT * FROM vw_FreelancerPaymentHistory WHERE Freelancer_ID = ? ORDER BY Payment_Date DESC, Payment_ID DESC");

$stmt->execute([$freelancerId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$received = 0; $pending = 0; $completedCount = 0;
foreach ($rows as $r) {
    if ($r['Payment_Status'] === 'Completed') { $received += (float)$r['Amount']; $completedCount++; }
    if ($r['Payment_Status'] === 'Pending') { $pending += (float)$r['Amount']; }
}

$pageTitle = 'Payments';
$pageSubtitle = 'View payment records for your assigned projects.';
$active = 'payments';

include 'includes/header.php';
?>

<div class="stats">
    <div class="stat"><div class="label">Total Payments</div><div class="value"><?= count($rows) ?></div></div>
    <div class="stat"><div class="label">Total Received</div><div class="value">Rs. <?= number_format($received, 2) ?></div></div>
    <div class="stat"><div class="label">Pending Amount</div><div class="value">Rs. <?= number_format($pending, 2) ?></div></div>
    <div class="stat"><div class="label">Completed Payments</div><div class="value"><?= $completedCount ?></div></div>
</div>

<div class="card">
    <h2>Payment History</h2>
    <?php if (!$rows): ?>
        <div class="empty">No payment records are available.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Payment ID</th><th>Project</th><th>Amount</th><th>Date</th><th>Method</th><th>Reference</th><th>Status</th></tr>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['Payment_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>Rs. <?= number_format((float)$r['Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Payment_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Payment_Method'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Transaction_Reference'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $r['Payment_Status'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['Payment_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>