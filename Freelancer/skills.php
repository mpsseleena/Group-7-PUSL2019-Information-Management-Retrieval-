<?php
require_once 'includes/auth.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $skillId = (int)($_POST['skill_id'] ?? 0);
        $years = filter_var($_POST['years'] ?? 0, FILTER_VALIDATE_INT);

        if ($skillId <= 0 || $years === false || $years < 0) {
            $flash = ['error', 'Select a skill and enter valid years of experience.'];
        } else {
            try {
                $stmt = $conn->prepare("EXEC sp_Freelancer_AddSkill @FreelancerID = ?, @SkillID = ?, @Years = ?");
                $stmt->execute([$freelancerId, $skillId, $years]);
                $flash = ['success', 'Skill added successfully.'];
            } catch (PDOException $e) {
                $flash = ['error', $e->getMessage()];
            }
        }
    } elseif (isset($_POST['remove'])) {
        $recordId = (int)$_POST['remove'];
        $stmt = $conn->prepare("DELETE FROM Freelancer_Skill WHERE Freelancer_Skill_ID = ? AND Freelancer_ID = ?");
        $stmt->execute([$recordId, $freelancerId]);
        $flash = $stmt->rowCount() > 0 ? ['success', 'Skill removed.'] : ['error', 'The skill could not be removed.'];
    }
}

$stmt = $conn->prepare("
    SELECT fs.Freelancer_Skill_ID, s.Skill_Name, s.Skill_Category, s.Skill_Description, fs.Years_of_Experience
    FROM Freelancer_Skill fs JOIN AI_Skill s ON s.Skill_ID = fs.Skill_ID
    WHERE fs.Freelancer_ID = ? ORDER BY s.Skill_Name
");
$stmt->execute([$freelancerId]);
$mine = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT Skill_ID, Skill_Name FROM AI_Skill
    WHERE NOT EXISTS (SELECT 1 FROM Freelancer_Skill fs WHERE fs.Freelancer_ID = ? AND fs.Skill_ID = AI_Skill.Skill_ID)
    ORDER BY Skill_Name
");
$stmt->execute([$freelancerId]);
$available = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Skills';
$pageSubtitle = 'Manage the AI skills shown to clients.';
$active = 'skills';

include 'includes/header.php';
?>

<div class="card">
    <h2>Add a Skill</h2>
    <form method="post" class="form-row" style="align-items:flex-end">
        <div class="form-group">
            <label>Skill</label>
            <select name="skill_id" required>
                <option value="">Select skill</option>
                <?php foreach ($available as $s): ?>
                    <option value="<?= (int)$s['Skill_ID'] ?>"><?= htmlspecialchars($s['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Years of Experience</label>
            <input type="number" name="years" min="0" value="0" required>
        </div>
        <div class="form-group" style="flex:0">
            <button class="btn" name="add" value="1" type="submit" <?= !$available ? 'disabled' : '' ?>>Add</button>
        </div>
    </form>
    <?php if (!$available): ?><p class="empty">You have already added all available skills.</p><?php endif; ?>
</div>

<div class="card">
    <h2>My Skills</h2>
    <?php if (!$mine): ?>
        <div class="empty">You have not added any skills yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Skill</th><th>Category</th><th>Description</th><th>Experience</th><th></th></tr>
                <?php foreach ($mine as $m): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($m['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($m['Skill_Category'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($m['Skill_Description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$m['Years_of_Experience'] ?> yrs</td>
                        <td>
                            <form method="post" onsubmit="return confirm('Remove this skill?')">
                                <button class="btn btn-sm btn-danger" name="remove" value="<?= (int)$m['Freelancer_Skill_ID'] ?>">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>