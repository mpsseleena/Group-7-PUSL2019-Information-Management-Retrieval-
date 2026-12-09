<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;
$statuses = ['Pending', 'Completed', 'Failed', 'Refunded'];
$methods = ['Bank Transfer', 'Card', 'Cash', 'Online Wallet'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $amountInput = $_POST['amount'] ?? '';
    $method = $_POST['method'] ?? '';
    $status = $_POST['status'] ?? '';
    $reference = trim($_POST['reference'] ?? '');

    if ($assignmentId <= 0 || !is_numeric($amountInput) || (float)$amountInput <= 0 || !in_array($method, $methods, true) || !in_array($status, $statuses, true) || strlen($reference) > 100) {
        $flash = ['error', 'Please enter valid payment details.'];
    } else {
        try {
            $stmt = $conn->prepare("EXEC sp_Manager_RecordPayment @AssignmentID = ?, @Amount = ?, @Method = ?, @Status = ?, @Reference = ?");
            $stmt->execute([$assignmentId, (float)$amountInput, $method, $status, $reference !== '' ? $reference : null]);
            $flash = ['success', 'Payment recorded successfully.'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status'])) {
    $paymentId = (int)$_POST['set_status'];
    $status = $_POST['status'] ?? '';
    if ($paymentId <= 0 || !in_array($status, $statuses, true)) {
        $flash = ['error', 'Please select a valid payment status.'];
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM Payment WHERE Payment_ID = ?");
        $stmt->execute([$paymentId]);
        if ((int)$stmt->fetchColumn() === 0) {
            $flash = ['error', 'Payment record not found.'];
        } else {
            $stmt = $conn->prepare("UPDATE Payment SET Payment_Status = ? WHERE Payment_ID = ?");
            $stmt->execute([$status, $paymentId]);
            $flash = ['success', 'Payment status updated successfully.'];
        }
    }
}

$stmt = $conn->query("SELECT * FROM vw_ManagerPaymentHistory ORDER BY Payment_Date DESC, Payment_ID DESC");

$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$completedTotal = 0; $pendingTotal = 0; $failedTotal = 0; $refundedTotal = 0;
foreach ($list as $payment) {
    $amount = (float)$payment['Amount'];
    if ($payment['Payment_Status'] === 'Completed') $completedTotal += $amount;
    elseif ($payment['Payment_Status'] === 'Pending') $pendingTotal += $amount;
    elseif ($payment['Payment_Status'] === 'Failed') $failedTotal += $amount;
    elseif ($payment['Payment_Status'] === 'Refunded') $refundedTotal += $amount;
}

$stmt = $conn->query("SELECT a.Assignment_ID, p.Project_Title, f.Full_Name FROM Project_Assignment a JOIN Project p ON p.Project_ID = a.Project_ID JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID WHERE a.Assignment_Status <> 'Cancelled' ORDER BY a.Assignment_ID DESC");
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Payments';
$pageSubtitle = 'Record and track payments between clients and freelancers.';
$active = 'payments';

include __DIR__ . '/includes/header.php';
?>

<div class="stats">
    <div class="stat"><div class="label">Total Payments</div><div class="value"><?= count($list) ?></div></div>
    <div class="stat"><div class="label">Completed</div><div class="value"><?= number_format($completedTotal, 2) ?></div></div>
    <div class="stat"><div class="label">Pending</div><div class="value"><?= number_format($pendingTotal, 2) ?></div></div>
    <div class="stat"><div class="label">Refunded / Failed</div><div class="value"><?= number_format($refundedTotal + $failedTotal, 2) ?></div></div>
</div>


<div class="card">
    <h2>Payment History</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No payment records are available.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Freelancer</th><th>Amount</th><th>Date</th><th>Method</th><th>Reference</th><th>Status</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php $statusClass = strtolower(str_replace(' ', '-', $r['Payment_Status'])); ?>
                    <tr>
                        <td><?= (int)$r['Payment_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Client_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Freelancer_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$r['Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Payment_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Payment_Method'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Transaction_Reference'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <select name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $r['Payment_Status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm" type="submit" name="set_status" value="<?= (int)$r['Payment_ID'] ?>">Set</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>