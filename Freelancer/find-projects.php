
<?php
require_once 'includes/auth.php';

$q = trim($_GET['q'] ?? '');

$sql = "SELECT *, 
        CASE WHEN EXISTS (SELECT 1 FROM Proposal p WHERE p.Project_ID = vw_FreelancerFindProjects.Project_ID AND p.Freelancer_ID = ?) THEN 1 ELSE 0 END AS Already_Applied
        FROM vw_FreelancerFindProjects WHERE 1=1";

$params = [$freelancerId];

if ($q !== '') {
    $sql .= " AND (Project_Title LIKE ? OR Project_Description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql .= " ORDER BY Created_Date DESC, Project_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$reqStmt = $conn->prepare("SELECT s.Skill_Name, r.Required_Level FROM Project_Requirement r JOIN AI_Skill s ON s.Skill_ID = r.Skill_ID WHERE r.Project_ID = ?");

$pageTitle = 'Find Projects';
$pageSubtitle = 'Browse open AI projects posted by clients and submit your proposals.';
$active = 'find-projects';

include 'includes/header.php';
?>

<form class="toolbar" method="get">
    <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search projects by title or description...">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline" href="find-projects.php">Clear</a><?php endif; ?>
</form>

<div class="card">
    <h2>Open Projects (<?= count($projects) ?>)</h2>
    <?php if (!$projects): ?><div class="empty">No open projects match your search.</div><?php endif; ?>
    <?php foreach ($projects as $p): ?>
        <?php $reqStmt->execute([$p['Project_ID']]); $requirements = $reqStmt->fetchAll(PDO::FETCH_ASSOC); ?>
        <div class="project-card">
            <h3><?= htmlspecialchars($p['Project_Title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <div class="meta">
                <span>Client: <?= htmlspecialchars($p['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></span>
                <span>Budget: <strong>Rs. <?= number_format((float)$p['Budget'], 2) ?></strong></span>
                <span>Start: <?= htmlspecialchars($p['Start_Date'] ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
                <span>Deadline: <?= htmlspecialchars($p['Deadline'] ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
                <span>Posted: <?= htmlspecialchars($p['Created_Date'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="desc"><?= htmlspecialchars(mb_strimwidth((string)$p['Project_Description'], 0, 350, '...'), ENT_QUOTES, 'UTF-8') ?></p>
            <div style="margin:10px 0">
                <?php foreach ($requirements as $r): ?>
                    <span class="chip"><?= htmlspecialchars($r['Skill_Name'], ENT_QUOTES, 'UTF-8') ?><?= $r['Required_Level'] ? ' · ' . htmlspecialchars($r['Required_Level'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                <?php endforeach; ?>
            </div>
            <?php if ($p['Already_Applied']): ?>
                <span class="badge">Proposal submitted</span>
            <?php else: ?>
                <a class="btn btn-sm" href="submit-proposal.php?project_id=<?= (int)$p['Project_ID'] ?>">Submit Proposal</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>