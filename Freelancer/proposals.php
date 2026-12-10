
<?php
require_once 'includes/auth.php';

$flash = null;

if (isset($_GET['submitted'])) {
    $flash = ['success', 'Your proposal was submitted successfully.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $proposalId = (int)$_POST['withdraw'];
    try {
        $stmt = $conn->prepare("EXEC sp_Freelancer_WithdrawProposal @ProposalID = ?, @FreelancerID = ?");
        $stmt->execute([$proposalId, $freelancerId]);
        $flash = ['success', 'Proposal withdrawn successfully.'];
    } catch (PDOException $e) {
        $flash = ['error', $e->getMessage()];
    }
}

$stmt = $conn->prepare("
    SELECT p.*, pr.Project_Title, pr.Budget, c.Organization_Name
    FROM Proposal p JOIN Project pr ON pr.Project_ID = p.Project_ID JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE p.Freelancer_ID = ? ORDER BY p.Submission_Date DESC, p.Proposal_ID DESC
");
$stmt->execute([$freelancerId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pending = 0; $accepted = 0; $rejected = 0;
foreach ($rows as $r) {
    if ($r['Proposal_Status'] === 'Pending') $pending++;
    if ($r['Proposal_Status'] === 'Accepted') $accepted++;
    if ($r['Proposal_Status'] === 'Rejected') $rejected++;
}

$pageTitle = 'My Proposals';
$pageSubtitle = 'Track the proposals you have submitted to clients.';
$active = 'proposals';

include 'includes/header.php';
?>

<div class="stats">
    <div class="stat"><div class="label">Total Proposals</div><div class="value"><?= count($rows) ?></div></div>
    <div class="stat"><div class="label">Pending</div><div class="value"><?= $pending ?></div></div>
    <div class="stat"><div class="label">Accepted</div><div class="value"><?= $accepted ?></div></div>
    <div class="stat"><div class="label">Rejected</div><div class="value"><?= $rejected ?></div></div>
</div>

<div class="card">
    <h2>Submitted Proposals</h2>
    <?php if (!$rows): ?>
        <div class="empty">You have not submitted any proposals yet. <a href="find-projects.php" style="color:#2e9e57">Find projects</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Project Budget</th><th>My Amount</th><th>Duration</th><th>Submitted</th><th>Status</th><th></th></tr>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['Proposal_ID'] ?></td>
                        <td><strong><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>Rs. <?= number_format((float)$r['Budget'], 2) ?></td>
                        <td>Rs. <?= number_format((float)$r['Proposed_Amount'], 2) ?></td>
                        <td><?= (int)$r['Estimated_Duration'] ?> days</td>
                        <td><?= htmlspecialchars($r['Submission_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $r['Proposal_Status'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['Proposal_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <?php if ($r['Proposal_Status'] === 'Pending'): ?>
                                <form method="post" onsubmit="return confirm('Withdraw this proposal?')">
                                    <button class="btn btn-sm btn-danger" type="submit" name="withdraw" value="<?= (int)$r['Proposal_ID'] ?>">Withdraw</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>