<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;

// Delete freelancer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {

    $id = (int)$_POST['delete'];

    try {
        $stmt = $conn->prepare("EXEC sp_Admin_DeleteFreelancer @FreelancerID = ?");
        $stmt->execute([$id]);

        $flash = ['success', 'Freelancer deleted.'];

    } catch (PDOException $e) {
        $flash = ['error', $e->getMessage()];
    }
}

// Search freelancers
$q = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM vw_AdminFreelancerList";


$params = [];
if ($q !== '') {
    $sql .= " WHERE Full_Name LIKE ? OR Email LIKE ? OR Location LIKE ?";
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= " ORDER BY Freelancer_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// View individual freelancer
$view = null;
$vSkills = [];
$vServ = [];
$vRating = 0;

if (isset($_GET['view'])) {
    $v = (int)$_GET['view'];
    $stmt = $conn->prepare("SELECT * FROM Freelancer WHERE Freelancer_ID = ?");
    $stmt->execute([$v]);
    $view = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($view) {
        $stmt = $conn->prepare("SELECT s.Skill_Name, fs.Years_of_Experience FROM Freelancer_Skill fs JOIN AI_Skill s ON s.Skill_ID = fs.Skill_ID WHERE fs.Freelancer_ID = ?");
        $stmt->execute([$v]);
        $vSkills = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("SELECT s.Service_Name, fs.Service_Price FROM Freelancer_Service fs JOIN AI_Service s ON s.Service_ID = fs.Service_ID WHERE fs.Freelancer_ID = ?");
        $stmt->execute([$v]);
        $vServ = $stmt->fetchAll(PDO::FETCH_ASSOC);

        
        $stmt = $conn->prepare("SELECT dbo.fn_GetFreelancerAverageRating(?) AS AvgRating");
        $stmt->execute([$v]);
        $vRating = (float)$stmt->fetchColumn();

    }
}

$pageTitle = 'Freelancers';
$pageSubtitle = 'View and manage registered freelancers.';
$active = 'freelancers';

include __DIR__ . '/includes/header.php';
?>

<!-- Individual Freelancer Details -->
<?php if ($view): ?>
    <div class="card">
        <h2><?= htmlspecialchars($view['Full_Name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <div class="meta">
            <span><?= htmlspecialchars($view['Email'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>Phone: <?= htmlspecialchars($view['Phone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
            <span>Location: <?= htmlspecialchars($view['Location'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
            <span>Experience: <?= (int)$view['Experience_Years'] ?> yrs</span>
            <span>Rating: <?= number_format($vRating, 1) ?> / 5</span>
            <span>Registered: <?= htmlspecialchars($view['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if (!empty($view['Portfolio_URL'])): ?>
            <p class="desc">Portfolio: <a href="<?= htmlspecialchars($view['Portfolio_URL'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="color:#2e9e57"><?= htmlspecialchars($view['Portfolio_URL'], ENT_QUOTES, 'UTF-8') ?></a></p>
        <?php endif; ?>

        <p style="margin-top:12px">
            <strong>Skills:</strong>
            <?php if (!empty($vSkills)): ?>
                <?php foreach ($vSkills as $s): ?>
                    <span class="chip"><?= htmlspecialchars($s['Skill_Name'], ENT_QUOTES, 'UTF-8') ?> · <?= (int)$s['Years_of_Experience'] ?> yrs</span>
                <?php endforeach; ?>
            <?php else: ?> - <?php endif; ?>
        </p>

        <p style="margin-top:8px">
            <strong>Services:</strong>
            <?php if (!empty($vServ)): ?>
                <?php foreach ($vServ as $s): ?>
                    <span class="chip"><?= htmlspecialchars($s['Service_Name'], ENT_QUOTES, 'UTF-8') ?> · <?= number_format((float)$s['Service_Price'], 2) ?></span>
                <?php endforeach; ?>
            <?php else: ?> - <?php endif; ?>
        </p>

        <p style="margin-top:12px"><a class="btn btn-sm btn-outline" href="freelancers.php">Close</a></p>
    </div>
<?php endif; ?>

<!-- Search Form -->
<form class="toolbar" method="get">
    <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search by name, email or location...">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?>
        <a class="btn btn-outline" href="freelancers.php">Clear</a>
    <?php endif; ?>
</form>

<!-- All Freelancers -->
<div class="card">
    <h2>All Freelancers (<?= count($list) ?>)</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No freelancers found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Location</th><th>Exp.</th><th>Skills</th><th>Projects</th><th>Registered</th><th>Actions</th></tr>
                <?php foreach ($list as $r): ?>
                    <tr>
                        <td><?= (int)$r['Freelancer_ID'] ?></td>
                        <td><strong><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Phone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Location'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$r['Experience_Years'] ?> yrs</td>
                        <td><?= (int)$r['Skills'] ?></td>
                        <td><?= (int)$r['Projects'] ?></td>
                        <td><?= htmlspecialchars($r['Registration_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-sm btn-outline" href="?view=<?= (int)$r['Freelancer_ID'] ?>">View</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this freelancer?')">
                                <button class="btn btn-sm btn-danger" name="delete" value="<?= (int)$r['Freelancer_ID'] ?>">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
