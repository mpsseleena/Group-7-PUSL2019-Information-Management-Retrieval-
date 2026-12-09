<?php

require_once __DIR__ . "/includes/auth.php";

$stmt = $conn->query("
    SELECT r.*, p.Project_Title, f.Full_Name, c.Organization_Name
    FROM Review r
    JOIN Project_Assignment a ON a.Assignment_ID = r.Assignment_ID
    JOIN Project p ON p.Project_ID = a.Project_ID
    JOIN Freelancer f ON f.Freelancer_ID = a.Freelancer_ID
    JOIN Client c ON c.Client_ID = p.Client_ID
    ORDER BY r.Review_Date DESC, r.Review_ID DESC
");
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRating = 0; $low = 0;
foreach ($list as $review) {
    $rating = (int)$review['Rating'];
    $totalRating += $rating;
    if ($rating <= 2) { $low++; }
}
$averageRating = count($list) > 0 ? $totalRating / count($list) : 0;

$pageTitle = 'Reviews';
$pageSubtitle = 'Feedback and ratings across all completed work.';
$active = 'reviews';

include __DIR__ . '/includes/header.php';
?>

<div class="stats">
    <div class="stat"><div class="label">Total Reviews</div><div class="value"><?= count($list) ?></div></div>
    <div class="stat"><div class="label">Average Rating</div><div class="value"><?= number_format($averageRating, 1) ?> / 5</div></div>
    <div class="stat"><div class="label">Low Ratings (1-2)</div><div class="value"><?= $low ?></div></div>
</div>

<div class="card">
    <h2>All Reviews</h2>
    <?php if (empty($list)): ?>
        <div class="empty">No reviews are available yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID</th><th>Project</th><th>Client</th><th>Freelancer</th><th>Reviewed By</th><th>Rating</th><th>Comment</th><th>Date</th></tr>
                <?php foreach ($list as $r): ?>
                    <?php $rating = max(0, min(5, (int)$r['Rating'])); ?>
                    <tr>
                        <td><?= (int)$r['Review_ID'] ?></td>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Reviewer_Type'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="stars"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></span></td>
                        <td><?= htmlspecialchars($r['Review_Comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['Review_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>