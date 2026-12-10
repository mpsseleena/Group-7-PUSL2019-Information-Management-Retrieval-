
<?php
require_once 'includes/auth.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $serviceId = (int)($_POST['service_id'] ?? 0);
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);

        if ($serviceId <= 0 || $price === false || $price < 0) {
            $flash = ['error', 'Select a service and enter a valid price.'];
        } else {
            try {
                $stmt = $conn->prepare("EXEC sp_Freelancer_AddService @FreelancerID = ?, @ServiceID = ?, @Price = ?");
                $stmt->execute([$freelancerId, $serviceId, $price]);
                $flash = ['success', 'Service added successfully.'];
            } catch (PDOException $e) {
                $flash = ['error', $e->getMessage()];
            }
        }
    } elseif (isset($_POST['update'])) {
        $recordId = (int)$_POST['update'];
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($recordId <= 0 || $price === false || $price < 0) {
            $flash = ['error', 'Enter a valid price.'];
        } else {
            $stmt = $conn->prepare("UPDATE Freelancer_Service SET Service_Price = ? WHERE Freelancer_Service_ID = ? AND Freelancer_ID = ?");
            $stmt->execute([$price, $recordId, $freelancerId]);
            $flash = $stmt->rowCount() > 0 ? ['success', 'Service price updated.'] : ['error', 'No service was updated.'];
        }
    } elseif (isset($_POST['remove'])) {
        // ... (keep original remove logic)
        $recordId = (int)$_POST['remove'];
        $stmt = $conn->prepare("DELETE FROM Freelancer_Service WHERE Freelancer_Service_ID = ? AND Freelancer_ID = ?");
        $stmt->execute([$recordId, $freelancerId]);
        $flash = $stmt->rowCount() > 0 ? ['success', 'Service removed.'] : ['error', 'The service could not be removed.'];
    }
}

$stmt = $conn->prepare("
    SELECT fs.Freelancer_Service_ID, s.Service_Name, s.Service_Category, s.Service_Description, fs.Service_Price
    FROM Freelancer_Service fs JOIN AI_Service s ON s.Service_ID = fs.Service_ID
    WHERE fs.Freelancer_ID = ? ORDER BY s.Service_Name
");
$stmt->execute([$freelancerId]);
$mine = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT Service_ID, Service_Name FROM AI_Service
    WHERE NOT EXISTS (SELECT 1 FROM Freelancer_Service fs WHERE fs.Freelancer_ID = ? AND fs.Service_ID = AI_Service.Service_ID)
    ORDER BY Service_Name
");
$stmt->execute([$freelancerId]);
$available = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Services';
$pageSubtitle = 'Choose the AI services you offer and set your prices.';
$active = 'services';

include 'includes/header.php';
?>

<div class="card">
    <h2>Offer a Service</h2>
    <form method="post" class="form-row" style="align-items:flex-end">
        <div class="form-group">
            <label>Service</label>
            <select name="service_id" required>
                <option value="">Select service</option>
                <?php foreach ($available as $s): ?>
                    <option value="<?= (int)$s['Service_ID'] ?>"><?= htmlspecialchars($s['Service_Name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Price (Rs.)</label>
            <input type="number" name="price" step="0.01" min="0" required>
        </div>
        <div class="form-group" style="flex:0">
            <button class="btn" name="add" value="1" type="submit" <?= !$available ? 'disabled' : '' ?>>Add</button>
        </div>
    </form>
    <?php if (!$available): ?><p class="empty">You have already added all available services.</p><?php endif; ?>
</div>

<div class="card">
    <h2>My Services</h2>
    <?php if (!$mine): ?>
        <div class="empty">You have not added any services yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Service</th><th>Category</th><th>Description</th><th>Price (Rs.)</th><th></th></tr>
                <?php foreach ($mine as $m): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($m['Service_Name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($m['Service_Category'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($m['Service_Description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" style="display:flex;gap:6px">
                                <input type="number" name="price" step="0.01" min="0" value="<?= htmlspecialchars((string)$m['Service_Price'], ENT_QUOTES, 'UTF-8') ?>" style="width:110px" required>
                                <button class="btn btn-sm btn-outline" name="update" value="<?= (int)$m['Freelancer_Service_ID'] ?>">Update</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" onsubmit="return confirm('Remove this service?')">
                                <button class="btn btn-sm btn-danger" name="remove" value="<?= (int)$m['Freelancer_Service_ID'] ?>">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>