<?php

require_once __DIR__ . "/includes/auth.php";

$adminId = (int)($_SESSION['admin_id'] ?? 0);
$flash = null;

// Update admin profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flash = ['error', 'Please enter a valid name and email address.'];
    } else {
        // Check whether another admin uses this email
        $stmt = $conn->prepare("SELECT COUNT(*) FROM Admin WHERE Email = ? AND Admin_ID <> ?");
        $stmt->execute([$email, $adminId]);
        $emailExists = (int)$stmt->fetchColumn();

        if ($emailExists > 0) {
            $flash = ['error', 'That email is already used by another account.'];
        } else {
            // Update admin details
            $stmt = $conn->prepare("UPDATE Admin SET Full_Name = ?, Email = ? WHERE Admin_ID = ?");
            $stmt->execute([$name, $email, $adminId]);
            $adminName = $name;
            $flash = ['success', 'Profile updated successfully.'];
        }
    }
}

// Get current admin details
$stmt = $conn->prepare("SELECT Admin_ID, Full_Name, Email, Role FROM Admin WHERE Admin_ID = ?");
$stmt->execute([$adminId]);
$a = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$a) {
    exit('Admin account could not be found.');
}

$pageTitle = 'My Profile';
$pageSubtitle = 'View and manage your account information.';
$active = 'profile';

include __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>Account Details</h2>
    <form method="post">
        <div class="form-row">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($a['Full_Name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($a['Email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?= htmlspecialchars($a['Role'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
            </div>
            <div class="form-group"></div>
        </div>
        <button class="btn" type="submit">Save Changes</button>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
