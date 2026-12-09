<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];

    try {
        $stmt = $conn->prepare("EXEC sp_Admin_DeleteClient @ClientID = ?");
        $stmt->execute([$id]);
        $flash = ['success', 'Client deleted.'];
    } catch (PDOException $e) {
        // Catch custom THROW errors from SQL
        $flash = ['error', $e->getMessage()];
    }
}



$q = trim($_GET['q'] ?? '');


$sql = "SELECT * FROM vw_AdminClientList";


$params = [];
if ($q !== '') {
    $sql .= " WHERE Organization_Name LIKE ? OR Client_Name LIKE ? OR Email LIKE ?";
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= " ORDER BY Client_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// View individual client
$view = null;
$vProj = [];
if (isset($_GET['view'])) {
    $v = (int)$_GET['view'];
    $stmt = $conn->prepare("SELECT * FROM Client WHERE Client_ID = ?");
    $stmt->execute([$v]);
    $view = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($view) {
        $stmt = $conn->prepare("SELECT Project_Title, Budget, Deadline, Project_Status FROM Project WHERE Client_ID = ? ORDER BY Project_ID DESC");
        $stmt->execute([$v]);
        $vProj = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'Clients';
$pageSubtitle = 'View and manage registered clients.';
$active = 'clients';

include __DIR__ . '/includes/header.php';
?>

<!-- Individual Client Details -->
<?php if ($view): ?>
    <div class="card">
        <h2><?= htmlspecialchars($view['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <div class="meta">
            <span>Contact: <?= htmlspecialchars($view['Client_Name'], ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars($view['Email'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>Phone: <?= htmlspecialchars($view['Phone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
            <span>Type: <?= htmlspecialchars($view['Client_Type'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
            <span>Address: <?= htmlspecialchars($view['Address'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
            <span>Registered: <?= htmlspecialchars($view['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if (!empty($vProj)): ?>
            <div class="table-wrap">
                <table>
                    <tr><th>Project</th><th>Budget</th><th>Deadline</th><th>Status</th></tr>
                    <?php foreach ($vProj as $pr): ?>
                        <?php
                        $status = (string)$pr['Project_Status'];
                        $statusClass = strtolower(str_replace(' ', '-', $status));
                        $statusClass = preg_replace('/[^a-z0-9_-]/', '', $statusClass);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($pr['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((float)$pr['Budget'], 2) ?></td>
                            <td><?= htmlspecialchars($pr['Deadline'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <div class="empty">This client has not posted any projects.</div>
        <?php endif; ?>
        <p style="margin-top:12px"><a class="btn btn-sm btn-outline" href="clients.php">Close</a></p>
    </div>
<?php endif; ?>

<!-- Search Form -->
<form class="toolbar" method="get">
    <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search by organization, contact or email...">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?>
        <a class="btn btn-outline" href="clients.php">Clear</a>
    <?php endif; ?>
</form>

<!-- All Clients -->
<div class="card">
    <h2>All Clients (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No clients found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Organization</th><th>Contact</th><th>Email</th><th>Phone</th><th>Type</th><th>Projects</th><th>Registered</th><th>Actions</th></tr>
                <?php foreach ($list as $r): ?>
                    <tr>
                        <td><?= (int)$r['Client_ID'] ?></td>
                        <td><strong><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['Client_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Phone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Client_Type'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$r['Projects'] ?></td>
                        <td><?= htmlspecialchars($r['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-sm btn-outline" href="?view=<?= (int)$r['Client_ID'] ?>">View</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this client?')">
                                <button class="btn btn-sm btn-danger" name="delete" value="<?= (int)$r['Client_ID'] ?>">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
