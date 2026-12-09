<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;
$statuses = ['Open', 'In Progress', 'Completed', 'Cancelled'];

// Update project status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status'])) {
    $st = $_POST['status'] ?? '';
    $projectId = (int)$_POST['set_status'];

    if (in_array($st, $statuses, true) && $projectId > 0) {
        $stmt = $conn->prepare("UPDATE Project SET Project_Status = ? WHERE Project_ID = ?");
        $stmt->execute([$st, $projectId]);
        $flash = ['success', 'Project status updated.'];
    } else {
        $flash = ['error', 'Invalid project status or project ID.'];
    }
}

// Filter projects by status
$filter = $_GET['status'] ?? '';

$sql = "SELECT * FROM vw_AdminProjectSummary";


$params = [];
if (in_array($filter, $statuses, true)) {
    $sql .= " WHERE Project_Status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY Project_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Projects';
$pageSubtitle = 'Oversee every project posted on the platform.';
$active = 'projects';

include __DIR__ . '/includes/header.php';
?>

<!-- Project Status Filter -->
<form class="toolbar" method="get">
    <select name="status" style="max-width:220px">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $filter === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
</form>

<!-- All Projects -->
<div class="card">
    <h2>Projects (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No projects found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Title</th><th>Client</th><th>Budget</th><th>Deadline</th><th>Proposals</th><th>Assigned To</th><th>Created</th><th>Status</th></tr>
                <?php foreach ($list as $r): ?>
                    <tr>
                        <td><?= (int)$r['Project_ID'] ?></td>
                        <td><strong><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$r['Budget'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Deadline'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$r['Proposals'] ?></td>
                        <td><?= htmlspecialchars($r['Assigned'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Created_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <select name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $r['Project_Status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm" name="set_status" value="<?= (int)$r['Project_ID'] ?>">Set</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
