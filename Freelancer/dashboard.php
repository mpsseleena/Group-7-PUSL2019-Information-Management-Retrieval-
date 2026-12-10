<?php

require_once 'includes/auth.php';

// Get freelancer details
$stmt = $conn->prepare("SELECT Full_Name, Profile_Picture FROM Freelancer WHERE Freelancer_ID = ?");
$stmt->execute([$freelancerId]);
$freelancer = $stmt->fetch(PDO::FETCH_ASSOC);

$profilePicture = !empty($freelancer['Profile_Picture']) ? "../" . $freelancer['Profile_Picture'] : "../Images/default-profile.png";

$stmt = $conn->prepare("SELECT * FROM vw_FreelancerDashboardStats WHERE Freelancer_ID = ?");
$stmt->execute([$freelancerId]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get latest 5 proposals
$stmt = $conn->prepare("
    SELECT TOP 5 p.Proposal_ID, pr.Project_Title, p.Proposed_Amount, p.Submission_Date, p.Proposal_Status
    FROM Proposal p JOIN Project pr ON pr.Project_ID = p.Project_ID
    WHERE p.Freelancer_ID = ? ORDER BY p.Submission_Date DESC, p.Proposal_ID DESC
");
$stmt->execute([$freelancerId]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get latest 5 open projects
$stmt = $conn->prepare("
    SELECT TOP 5 pr.Project_ID, pr.Project_Title, pr.Budget, pr.Deadline, c.Organization_Name
    FROM Project pr JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE pr.Project_Status = 'Open'
      AND NOT EXISTS (SELECT 1 FROM Proposal p WHERE p.Project_ID = pr.Project_ID AND p.Freelancer_ID = ?)
    ORDER BY pr.Created_Date DESC, pr.Project_ID DESC
");
$stmt->execute([$freelancerId]);
$open = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get latest 5 client reviews
$stmt = $conn->prepare("
    SELECT TOP 5 R.Review_ID, R.Rating, R.Review_Comment, R.Review_Date, P.Project_Title, C.Client_Name
    FROM Review R
    INNER JOIN Project_Assignment PA ON R.Assignment_ID = PA.Assignment_ID
    INNER JOIN Project P ON PA.Project_ID = P.Project_ID
    INNER JOIN Client C ON P.Client_ID = C.Client_ID
    WHERE PA.Freelancer_ID = ? AND R.Reviewer_Type = 'Client'
    ORDER BY R.Review_Date DESC, R.Review_ID DESC
");
$stmt->execute([$freelancerId]);
$clientReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Freelancer Dashboard';
$pageSubtitle = 'Overview of your work, proposals and earnings.';
$active = 'dashboard';

include 'includes/header.php';
?>

<div class="freelancer-profile">
    <img src="<?= htmlspecialchars($profilePicture, ENT_QUOTES, 'UTF-8') ?>" alt="Freelancer Profile Picture" onerror="this.src='../Images/default-profile.png'">
    <div class="freelancer-profile-details">
        <strong><?= htmlspecialchars($freelancer['Full_Name'] ?? 'Freelancer', ENT_QUOTES, 'UTF-8') ?></strong>
        <p>Freelancer Account</p>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="label">Active Projects</div><div class="value"><?= (int)$stats['ActiveProjects'] ?></div></div>
    <div class="stat"><div class="label">Pending Proposals</div><div class="value"><?= (int)$stats['PendingProposals'] ?></div></div>
    <div class="stat"><div class="label">Completed Projects</div><div class="value"><?= (int)$stats['CompletedProjects'] ?></div></div>
    <div class="stat"><div class="label">Total Earnings</div><div class="value">Rs. <?= number_format((float)$stats['Earnings'], 2) ?></div></div>
    <div class="stat"><div class="label">Average Rating</div><div class="value"><?= number_format((float)$stats['AverageRating'], 1) ?> / 5</div></div>
</div>

<div class="card">
    <h2>Latest Client Reviews</h2>
    <?php if (!$clientReviews): ?>
        <div class="empty">You haven't received any client reviews yet.</div>
    <?php else: ?>
        <?php foreach ($clientReviews as $review): ?>
            <div class="client-review">
                <h3><?= htmlspecialchars($review['Project_Title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p style="color: #666; font-size: 13px;">Client: <?= htmlspecialchars($review['Client_Name'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="review-rating"><?= str_repeat("★", (int)$review['Rating']) ?> (<?= (int)$review['Rating'] ?>/5)</p>
                <p><?= nl2br(htmlspecialchars($review['Review_Comment'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                <span class="review-date"><?= htmlspecialchars($review['Review_Date'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Recent Proposals</h2>
    <?php if (!$recent): ?>
        <div class="empty">You haven't submitted any proposals yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Project</th><th>Proposed Amount</th><th>Submitted</th><th>Status</th></tr>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>Rs. <?= number_format((float)$r['Proposed_Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($r['Submission_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $r['Proposal_Status'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($r['Proposal_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Latest Open Projects</h2>
    <?php if (!$open): ?>
        <div class="empty">No open projects are available right now.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Project</th><th>Client</th><th>Budget</th><th>Deadline</th><th></th></tr>
                <?php foreach ($open as $o): ?>
                    <tr>
                        <td><?= htmlspecialchars($o['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($o['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>Rs. <?= number_format((float)$o['Budget'], 2) ?></td>
                        <td><?= htmlspecialchars($o['Deadline'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="btn btn-sm" href="submit-proposal.php?project_id=<?= (int)$o['Project_ID'] ?>">Apply</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>