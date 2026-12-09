<?php
require_once 'includes/auth.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);

    if (isset($_POST['complete'])) {
        try {
            $stmt = $conn->prepare("EXEC sp_Freelancer_CompleteAssignment @AssignmentID = ?, @FreelancerID = ?");
            $stmt->execute([$assignmentId, $freelancerId]);
            $flash = ['success', 'Project marked as completed.'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    } elseif (isset($_POST['complaint'])) {
        $description = trim($_POST['description'] ?? '');
        if ($description === '') {
            $flash = ['error', 'Please describe your complaint.'];
        } else {
            try {
                $stmt = $conn->prepare("EXEC sp_Freelancer_SubmitComplaint @AssignmentID = ?, @FreelancerID = ?, @Description = ?");
                $stmt->execute([$assignmentId, $freelancerId, $description]);
                $flash = ['success', 'Your complaint has been sent to the admin team.'];
            } catch (PDOException $e) {
                $flash = ['error', $e->getMessage()];
            }
        }
    }
}

$stmt = $conn->prepare("
    SELECT a.Assignment_ID, a.Assigned_Date, a.Assignment_Status, pr.Project_Title, pr.Project_Description, pr.Deadline, pr.Budget,
           p.Proposed_Amount, c.Organization_Name, c.Client_Name, c.Email AS Client_Email
    FROM Project_Assignment a
    JOIN Project pr ON pr.Project_ID = a.Project_ID
    JOIN Proposal p ON p.Proposal_ID = a.Proposal_ID
    JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE a.Freelancer_ID = ?
    ORDER BY a.Assigned_Date DESC, a.Assignment_ID DESC
");
$stmt->execute([$freelancerId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Projects';
$pageSubtitle = 'Projects you have been assigned to.';
$active = 'my-projects';

include 'includes/header.php';
?>

<div class="card">
    <h2>Assigned Projects</h2>
    <?php if (!$rows): ?>
        <div class="empty">You have not been assigned to any projects yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Agreed Amount</th><th>Deadline</th><th>Assigned</th><th>Status</th><th>Actions</th></tr>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['Assignment_ID'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <details>
                                <summary>Details</summary>
                                <p class="desc" style="margin-top:6px;max-width:380px"><?= nl2br(htmlspecialchars($r['Project_Description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                            </details>
                        </td>
                        <td>
                            <?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?><br>
                            <small><?= htmlspecialchars($r['Client_Name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($r['Client_Email'], ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td>Rs. <?= number_format((float)$r['Proposed_Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Deadline'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Assigned_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $r['Assignment_Status'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['Assignment_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td style="min-width:190px">
                            <?php if ($r['Assignment_Status'] === 'Active'): ?>
                                <form method="post" onsubmit="return confirm('Mark this project as completed?')" style="margin-bottom:8px">
                                    <input type="hidden" name="assignment_id" value="<?= (int)$r['Assignment_ID'] ?>">
                                    <button class="btn btn-sm" name="complete" value="1">Mark Completed</button>
                                </form>
                            <?php endif; ?>
                            <details>
                                <summary>Raise complaint</summary>
                                <form method="post" style="margin-top:6px">
                                    <input type="hidden" name="assignment_id" value="<?= (int)$r['Assignment_ID'] ?>">
                                    <textarea name="description" style="min-height:70px" required></textarea>
                                    <button class="btn btn-sm btn-outline" name="complaint" value="1" style="margin-top:6px">Send</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>