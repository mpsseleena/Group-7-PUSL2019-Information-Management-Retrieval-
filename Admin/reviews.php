<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;

// Delete review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {

    $reviewId = (int)$_POST['delete'];

    if ($reviewId > 0) {

        $stmt = $conn->prepare("
            DELETE FROM Review
            WHERE Review_ID = ?
        ");

        $stmt->execute([$reviewId]);

        $flash = ['success', 'Review removed successfully.'];
    }
}


// Update complaint status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_complaint'])) {

    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $status = $_POST['complaint_status'] ?? '';

    $allowedStatuses = [
        'Pending',
        'Under Review',
        'Resolved',
        'Rejected'
    ];

    if ($complaintId > 0 && in_array($status, $allowedStatuses, true)) {

        $stmt = $conn->prepare("
            UPDATE Complaint
            SET Complaint_Status = ?
            WHERE Complaint_ID = ?
        ");

        $stmt->execute([$status, $complaintId]);

        $flash = ['success', 'Complaint status updated successfully.'];

    } else {

        $flash = ['error', 'Invalid complaint or status.'];
    }
}


// Get all reviews
$sql = "
    SELECT
        r.Review_ID,
        r.Reviewer_Type,
        r.Rating,
        r.Review_Comment,
        r.Review_Date,
        p.Project_Title,
        f.Full_Name,
        c.Organization_Name
    FROM Review r
    INNER JOIN Project_Assignment pa
        ON r.Assignment_ID = pa.Assignment_ID
    INNER JOIN Project p
        ON pa.Project_ID = p.Project_ID
    INNER JOIN Freelancer f
        ON pa.Freelancer_ID = f.Freelancer_ID
    INNER JOIN Client c
        ON p.Client_ID = c.Client_ID
    ORDER BY r.Review_Date DESC, r.Review_ID DESC
";

$stmt = $conn->query($sql);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Calculate average rating
$avg = 0;

if (!empty($list)) {

    $totalRating = 0;

    foreach ($list as $r) {
        $totalRating += (int)$r['Rating'];
    }

    $avg = $totalRating / count($list);
}


// Get all complaints
$sql = "
    SELECT
        co.Complaint_ID,
        co.Raised_By,
        co.Complaint_Description,
        co.Complaint_Date,
        co.Complaint_Status,
        p.Project_Title,
        c.Organization_Name,
        f.Full_Name
    FROM Complaint co
    INNER JOIN Project_Assignment pa
        ON co.Assignment_ID = pa.Assignment_ID
    INNER JOIN Project p
        ON pa.Project_ID = p.Project_ID
    INNER JOIN Client c
        ON p.Client_ID = c.Client_ID
    INNER JOIN Freelancer f
        ON pa.Freelancer_ID = f.Freelancer_ID
    ORDER BY co.Complaint_Date DESC, co.Complaint_ID DESC
";

$stmt = $conn->query($sql);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);


$pageTitle = 'Reviews';
$pageSubtitle = 'Moderate ratings, feedback and complaints between clients and freelancers.';
$active = 'reviews';

include __DIR__ . '/includes/header.php';

?>

<!-- Notification -->
<?php if ($flash): ?>

    <div class="<?= $flash[0] === 'success' ? 'alert-success' : 'alert-error' ?>">
        <?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?>
    </div>

<?php endif; ?>


<!-- Statistics -->
<div class="stats">

    <div class="stat">
        <div class="label">Total Reviews</div>
        <div class="value"><?= count($list) ?></div>
    </div>

    <div class="stat">
        <div class="label">Average Rating</div>
        <div class="value"><?= number_format($avg, 1) ?> / 5</div>
    </div>

    <div class="stat">
        <div class="label">Total Complaints</div>
        <div class="value"><?= count($complaints) ?></div>
    </div>

</div>


<!-- All Reviews -->
<div class="card">

    <h2>All Reviews</h2>

    <?php if (empty($list)): ?>

        <div class="empty">No reviews have been submitted yet.</div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Client</th>
                    <th>Freelancer</th>
                    <th>Reviewed By</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                    <th></th>
                </tr>

                <?php foreach ($list as $r): ?>

                    <?php
                    $rating = max(0, min(5, (int)$r['Rating']));
                    ?>

                    <tr>

                        <td><?= (int)$r['Review_ID'] ?></td>

                        <td>
                            <?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['Full_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['Reviewer_Type'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <span class="stars">
                                <?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?>
                            </span>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['Review_Comment'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['Review_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <form method="post"
                                  onsubmit="return confirm('Remove this review?')">

                                <button
                                    class="btn btn-sm btn-danger"
                                    type="submit"
                                    name="delete"
                                    value="<?= (int)$r['Review_ID'] ?>">
                                    Remove
                                </button>

                            </form>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php endif; ?>

</div>


<!-- All Complaints -->
<div class="card">

    <h2>All Complaints</h2>

    <?php if (empty($complaints)): ?>

        <div class="empty">No complaints have been submitted yet.</div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Client</th>
                    <th>Freelancer</th>
                    <th>Raised By</th>
                    <th>Complaint</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>

                <?php foreach ($complaints as $c): ?>

                    <tr>

                        <td>
                            <?= (int)$c['Complaint_ID'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Project_Title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Organization_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Full_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Raised_By'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Complaint_Description'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($c['Complaint_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <!-- Status and Review Button -->
                        <td>

                            <form method="post" style="display:flex; gap:8px; align-items:center;">

                                <input
                                    type="hidden"
                                    name="complaint_id"
                                    value="<?= (int)$c['Complaint_ID'] ?>">

                                <select name="complaint_status" required>

                                    <?php
                                    $statuses = [
                                        'Pending',
                                        'Under Review',
                                        'Resolved',
                                        'Rejected'
                                    ];
                                    ?>

                                    <?php foreach ($statuses as $status): ?>

                                        <option
                                            value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $c['Complaint_Status'] === $status ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <button
                                    type="submit"
                                    name="update_complaint"
                                    value="1"
                                    class="btn btn-sm">

                                    Submit

                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php endif; ?>

</div>


<?php include __DIR__ . '/includes/footer.php'; ?>
