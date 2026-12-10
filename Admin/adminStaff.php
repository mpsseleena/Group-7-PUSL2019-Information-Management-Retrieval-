<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;
$roles = ['Admin', 'Moderator'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

   
    if (isset($_POST['add'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6 || !in_array($role, $roles, true)) {
            $flash = ['error', 'Enter a name, valid email, role and password of at least 6 characters.'];
        } else {
            try {
                $stmt = $conn->prepare("EXEC sp_Admin_AddAdmin @FullName = ?, @Email = ?, @Password = ?, @Role = ?");
                $stmt->execute([$name, $email, $pass, $role]);
                $flash = ['success', 'Admin account created successfully.'];
            } catch (PDOException $e) {
                $flash = ['error', $e->getMessage()];
            }
        }
    }


   
    elseif (isset($_POST['set_role'])) {
        $id = (int)$_POST['set_role'];
        $role = $_POST['role'] ?? '';
        if ($id === $adminId) {
            $flash = ['error', 'You cannot change your own role.'];
        } elseif (in_array($role, $roles, true)) {
            $stmt = $conn->prepare("UPDATE Admin SET Role = ? WHERE Admin_ID = ?");
            $stmt->execute([$role, $id]);
            $flash = ['success', 'Admin role updated successfully.'];
        }
    }


    elseif (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        try {
            $stmt = $conn->prepare("EXEC sp_Admin_DeleteAdmin @AdminID = ?, @CurrentAdminID = ?");
            $stmt->execute([$id, $adminId]);
            $flash = ['success', 'Admin account deleted successfully.'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }

}

$stmt = $conn->query("SELECT Admin_ID, Full_Name, Email, Role FROM Admin ORDER BY Admin_ID");
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admin Staff';
$pageSubtitle = 'Manage administrator and moderator accounts.';
$active = 'staff';

include __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>Add Admin Account</h2>
    <form method="post">
        <div class="form-row">
            <div class="form-group"><label>Full Name *</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password *</label><input type="password" name="password" minlength="6" maxlength="50" required></div>
            <div class="form-group"><label>Role *</label><select name="role" required><option value="Admin">Admin</option><option value="Moderator">Moderator</option></select></div>
        </div>
        <button class="btn" type="submit" name="add" value="1">Create Admin Account</button>
    </form>
</div>

<div class="card">
    <h2>All Admin Accounts (<?= count($list) ?>)</h2>
    <div class="table-wrap">
        <table>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td><?= (int)$r['Admin_ID'] ?></td>
                    <td><strong><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></strong><?php if ((int)$r['Admin_ID'] === $adminId): ?><span class="role">You</span><?php endif; ?></td>
                    <td><?= htmlspecialchars($r['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="post" class="inline-form">
                            <select name="role">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $r['Role'] === $role ? 'selected' : '' ?>><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm" type="submit" name="set_role" value="<?= (int)$r['Admin_ID'] ?>">Set</button>
                        </form>
                    </td>
                    <td>
                        
                            <form method="post" onsubmit="return confirm('Delete this admin account?')">
                                <button class="btn btn-sm btn-danger" type="submit" name="delete" value="<?= (int)$r['Admin_ID'] ?>">Delete</button>
                            </form>
                        
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
