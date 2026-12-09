<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cat = trim($_POST['category'] ?? '');

    // Add new service
    if (isset($_POST['add'])) {
        if ($name === '') {
            $flash = ['error', 'Name is required.'];
        } else {
            try {
                $stmt = $conn->query("SELECT ISNULL(MAX(Service_ID), 0) + 1 FROM AI_Service");
                $id = (int)$stmt->fetchColumn();
                $stmt = $conn->prepare("INSERT INTO AI_Service (Service_ID, Service_Name, Service_Description, Service_Category) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id, $name, $desc, $cat]);
                $flash = ['success', 'Service added successfully.'];
            } catch (PDOException $e) {
                $flash = ['error', 'Unable to add service. Please try again.'];
            }
        }
    }

    // Update existing service
    elseif (isset($_POST['save'])) {
        $id = (int)$_POST['save'];
        if ($name === '' || $id <= 0) {
            $flash = ['error', 'Service name is required.'];
        } else {
            $stmt = $conn->prepare("UPDATE AI_Service SET Service_Name = ?, Service_Description = ?, Service_Category = ? WHERE Service_ID = ?");
            $stmt->execute([$name, $desc, $cat, $id]);
            $flash = ['success', 'Service updated successfully.'];
        }
    }

    // [ADDED START - Replaced manual check with Stored Procedure]
    elseif (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        try {
            $stmt = $conn->prepare("EXEC sp_Admin_DeleteService @ServiceID = ?");
            $stmt->execute([$id]);
            $flash = ['success', 'Service deleted successfully.'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }

}


$stmt = $conn->query("SELECT * FROM vw_AdminServiceUsage ORDER BY Service_Name");

$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'AI Services';
$pageSubtitle = 'Manage the options freelancers and clients can choose from.';
$active = 'services';

include __DIR__ . '/includes/header.php';
?>

<!-- Add New Service -->
<div class="card">
    <h2>Add Service</h2>
    <form method="post">
        <div class="form-row">
            <div class="form-group"><label>Name *</label><input type="text" name="name" maxlength="100" required></div>
            <div class="form-group"><label>Category</label><input type="text" name="category" maxlength="100"></div>
            <div class="form-group"><label>Description</label><input type="text" name="description" maxlength="100"></div>
        </div>
        <button class="btn" name="add" value="1">Add</button>
    </form>
</div>

<!-- All AI Services -->
<div class="card">
    <h2>All AI Services (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">Nothing added yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Name</th><th>Category</th><th>Description</th><th>In Use</th><th>Actions</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php $fid = 'f' . (int)$r['Service_ID']; ?>
                    <tr>
                        <td><?= (int)$r['Service_ID'] ?></td>
                        <td><input form="<?= $fid ?>" type="text" name="name" value="<?= htmlspecialchars($r['Service_Name'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required></td>
                        <td><input form="<?= $fid ?>" type="text" name="category" value="<?= htmlspecialchars($r['Service_Category'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="100"></td>
                        <td><input form="<?= $fid ?>" type="text" name="description" value="<?= htmlspecialchars($r['Service_Description'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="100"></td>
                        <td><?= (int)$r['Used'] ?></td>
                        <td style="white-space:nowrap">
                            <form id="<?= $fid ?>" method="post" class="inline-form">
                                <button class="btn btn-sm" name="save" value="<?= (int)$r['Service_ID'] ?>">Save</button>
                                <button class="btn btn-sm btn-danger" name="delete" value="<?= (int)$r['Service_ID'] ?>" onclick="return confirm('Delete this service?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
