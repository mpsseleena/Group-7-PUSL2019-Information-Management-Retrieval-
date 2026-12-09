
<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;
$statuses = ['Active', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status'])) {
    $assignmentId = (int)$_POST['set_status'];
    $status = $_POST['status'] ?? '';

    if ($assignmentId <= 0 || !in_array($status, $statuses, true)) {
        $flash = ['error', 'Please select a valid assignment status.'];
    } else {
        try {
            $stmt = $conn->prepare("EXEC sp_Manager_UpdateAssignmentStatus @AssignmentID = ?, @Status = ?");
            $stmt->execute([$assignmentId, $status]);
            
            $statusMap = ['Active' => 'In Progress', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'];
            $flash = ['success', 'Assignment updated successfully. Project status changed to ' . $statusMap[$status] . '.'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }
}

$stmt = $conn->query("
    SELECT
        a.Assignment_ID, a.Assigned_Date, a.Assignment_Status, p.Project_Title, p.Deadline,
        pr.Proposed_Amount, f.Full_Name, c.Organization_Name,
        (SELECT ISNULL(SUM(Amount), 0) FROM Payment y WHERE y.Assignment_ID = a.Assignment_ID AND y.Payment_Status = 'Completed') AS Paid
    FROM Project_Assignment a
    JOIN Project p ON p.Project_ID = a.Project_ID
    JOIN Proposal pr ON pr.Proposal_ID = a.Proposal_ID
    JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
    JOIN Client c ON c.Client_ID = p.Client_ID
    ORDER BY a.Assignment_ID DESC
");
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Assignments';
$pageSubtitle = 'Track freelancers assigned to projects and update progress.';
$active = 'assignments';

include __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h2>Project Assignments (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No assignments yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Freelancer</th><th>Agreed</th><th>Paid</th><th>Deadline</th><th>Assigned</th><th>Status</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php $statusClass = strtolower(str_replace(' ', '-', $r['Assignment_Status'])); ?>
                    <tr>
                        <td><?= (int)$r['Assignment_ID'] ?></td>
                        <td><strong><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$r['Proposed_Amount'], 2) ?></td>
                        <td><?= number_format((float)$r['Paid'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Deadline'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Assigned_Date'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <select name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $r['Assignment_Status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm" type="submit" name="set_status" value="<?= (int)$r['Assignment_ID'] ?>">Set</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>