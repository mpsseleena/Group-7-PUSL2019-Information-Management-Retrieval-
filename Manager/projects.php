<?php

require_once __DIR__ . "/includes/auth.php";

$statuses = ['Open', 'In Progress', 'Completed', 'Cancelled'];
$filter = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

if (!in_array($filter, $statuses, true)) { $filter = ''; }

$sql = "SELECT * FROM vw_ManagerProjectSummary WHERE 1=1";
$params = [];

if ($filter !== '') {
    $sql .= " AND Project_Status = ?";
    $params[] = $filter;
}

if ($q !== '') {
    $sql .= " AND (Project_Title LIKE ? OR Organization_Name LIKE ?)";
    $params[] = "%" . $q . "%";
    $params[] = "%" . $q . "%";
}

$sql .= " ORDER BY Project_ID DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Projects";
$pageSubtitle = "Monitor every project, its proposals and who is working on it.";
$active = "projects";

include __DIR__ . "/includes/header.php";
?>

<form class="toolbar" method="get">
    <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search by project or client...">
    <select name="status" style="max-width:200px">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $filter === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
</form>

<div class="card">
    <h2>Projects (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No projects found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Title</th><th>Client</th><th>Budget</th><th>Start</th><th>Deadline</th><th>Proposals</th><th>Assigned To</th><th>Status</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php
                    $status = (string)$r['Project_Status'];
                    $statusClass = strtolower(str_replace(' ', '-', $status));
                    $startDate = !empty($r['Start_Date']) ? date('Y-m-d', strtotime((string)$r['Start_Date'])) : '-';
                    $deadline = !empty($r['Deadline']) ? date('Y-m-d', strtotime((string)$r['Deadline'])) : '-';
                    ?>
                    <tr>
                        <td><?= (int)$r['Project_ID'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <details>
                                <summary>Description</summary>
                                <p class="desc" style="max-width:380px; margin-top:6px"><?= htmlspecialchars((string)($r['Project_Description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                            </details>
                        </td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$r['Budget'], 2) ?></td>
                        <td><?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($deadline, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$r['Proposals'] ?></td>
                        <td><?= htmlspecialchars($r['Assigned'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/includes/footer.php"; ?>