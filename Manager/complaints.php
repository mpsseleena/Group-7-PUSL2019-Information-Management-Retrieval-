<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;
$statuses = ['Pending', 'Under Review', 'Resolved', 'Rejected'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $complaintId = (int)$_POST['update'];
    $status = $_POST['status'] ?? '';

    if ($complaintId <= 0 || !in_array($status, $statuses, true)) {
        $flash = ['error', 'Please select a valid complaint status.'];
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM Complaint WHERE Complaint_ID = ?");
        $stmt->execute([$complaintId]);
        if ((int)$stmt->fetchColumn() === 0) {
            $flash = ['error', 'Complaint not found.'];
        } else {
            $stmt = $conn->prepare("UPDATE Complaint SET Complaint_Status = ? WHERE Complaint_ID = ?");
            $stmt->execute([$status, $complaintId]);
            $flash = ['success', 'Complaint status updated successfully.'];
        }
    }
}

$filter = $_GET['status'] ?? '';
if (!in_array($filter, $statuses, true)) { $filter = ''; }

$sql = "SELECT * FROM vw_ManagerComplaintSummary WHERE 1=1";

$params = [];
if ($filter !== '') {
    $sql .= " AND Complaint_Status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY Complaint_Date DESC, Complaint_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Complaints';
$pageSubtitle = 'Review complaints raised by clients and freelancers.';
$active = 'complaints';

include __DIR__ . '/includes/header.php';
?>

<form class="toolbar" method="get">
    <select name="status" style="max-width:220px">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $filter === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
</form>

<div class="card">
    <h2>Complaints (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No complaints found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Freelancer</th><th>Raised By</th><th>Complaint</th><th>Date</th><th>Assigned Admin</th><th>Status</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php $statusClass = strtolower(str_replace(' ', '-', $r['Complaint_Status'])); ?>
                    <tr>
                        <td><?= (int)$r['Complaint_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Client_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Freelancer_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Raised_By'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="max-width:300px" class="desc"><?= htmlspecialchars($r['Complaint_Description'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Complaint_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Handler_Name'] ?? 'Not assigned', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <select name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $r['Complaint_Status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm" type="submit" name="update" value="<?= (int)$r['Complaint_ID'] ?>">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>