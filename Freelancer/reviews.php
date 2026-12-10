
<?php
require_once 'includes/auth.php';

$flash = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $rating = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT);
    $comment = trim($_POST['comment'] ?? '');

    if ($assignmentId <= 0 || $rating === false || $rating < 1 || $rating > 5) {
        $flash = ['error', 'Choose a completed project and a rating from 1 to 5.'];
    } elseif (strlen($comment) > 1000000) {
        $flash = ['error', 'Your review comment is too long.'];
    } else {
        try {
            $stmt = $conn->prepare("EXEC sp_Freelancer_SubmitReview @AssignmentID = ?, @FreelancerID = ?, @Rating = ?, @Comment = ?");
            $stmt->execute([$assignmentId, $freelancerId, $rating, $comment]);
            $flash = ['success', 'Review submitted successfully. Thank you!'];
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_complaint'])) {
    $assignmentId = (int)($_POST['complaint_assignment_id'] ?? 0);
    $description = trim($_POST['complaint_description'] ?? '');

    if ($assignmentId <= 0) {
        $flash = ['error', 'Please select a project.'];
    } elseif ($description === '') {
        $flash = ['error', 'Please enter your complaint description.'];
    } else {
        try {
            // Verify that the selected assignment belongs to this freelancer.
            $check = $conn->prepare("
                SELECT Assignment_ID
                FROM Project_Assignment
                WHERE Assignment_ID = ?
                  AND Freelancer_ID = ?
            ");
            $check->execute([$assignmentId, $freelancerId]);

            if (!$check->fetch()) {
                $flash = ['error', 'Invalid project selection.'];
            } else {
                // Generate the next Complaint_ID.
                $stmt = $conn->prepare("
                    INSERT INTO Complaint
                    (Complaint_ID, Assignment_ID, Raised_By,
                     Complaint_Description, Complaint_Status)
                    VALUES (
                        (SELECT ISNULL(MAX(Complaint_ID), 0) + 1 FROM Complaint),
                        ?, 'Freelancer', ?, 'Pending'
                    )
                ");

                $stmt->execute([$assignmentId, $description]);

                $flash = ['success', 'Your complaint has been submitted successfully.'];
            }
        } catch (PDOException $e) {
            $flash = ['error', $e->getMessage()];
        }
    }
}


$stmt = $conn->prepare("
    SELECT r.Review_ID, r.Rating, r.Review_Comment, r.Review_Date,
           pr.Project_Title, c.Organization_Name
    FROM Review r
    JOIN Project_Assignment a ON a.Assignment_ID = r.Assignment_ID
    JOIN Project pr ON pr.Project_ID = a.Project_ID
    JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE a.Freelancer_ID = ? AND r.Reviewer_Type = 'Client'
    ORDER BY r.Review_Date DESC, r.Review_ID DESC
");
$stmt->execute([$freelancerId]);
$received = $stmt->fetchAll(PDO::FETCH_ASSOC);

$avg = 0;

if (count($received) > 0) {
    $ratings = array_column($received, 'Rating');
    $avg = array_sum($ratings) / count($ratings);
}


$stmt = $conn->prepare("
    SELECT a.Assignment_ID, pr.Project_Title, c.Organization_Name
    FROM Project_Assignment a
    JOIN Project pr ON pr.Project_ID = a.Project_ID
    JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE a.Freelancer_ID = ?
      AND a.Assignment_Status = 'Completed'
      AND NOT EXISTS (
          SELECT 1
          FROM Review r
          WHERE r.Assignment_ID = a.Assignment_ID
            AND r.Reviewer_Type = 'Freelancer'
      )
    ORDER BY a.Assigned_Date DESC
");
$stmt->execute([$freelancerId]);
$toReview = $stmt->fetchAll(PDO::FETCH_ASSOC);


$stmt = $conn->prepare("
    SELECT a.Assignment_ID, pr.Project_Title, c.Organization_Name
    FROM Project_Assignment a
    JOIN Project pr ON pr.Project_ID = a.Project_ID
    JOIN Client c ON c.Client_ID = pr.Client_ID
    WHERE a.Freelancer_ID = ?
      AND a.Assignment_Status = 'Completed'
    ORDER BY a.Assigned_Date DESC
");
$stmt->execute([$freelancerId]);
$complaintProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Reviews';
$pageSubtitle = 'Feedback and ratings from clients, and reviews you give.';
$active = 'reviews';

include 'includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?= $flash[0] === 'success' ? 'success' : 'error' ?>">
        <?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat">
        <div class="label">Total Reviews</div>
        <div class="value"><?= count($received) ?></div>
    </div>

    <div class="stat">
        <div class="label">Average Rating</div>
        <div class="value"><?= number_format($avg, 1) ?> / 5</div>
    </div>
</div>



<div class="card">
    <h2>Client Reviews</h2>

    <?php if (!$received): ?>
        <div class="empty">No reviews are available for your projects yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Project</th>
                    <th>Client</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                </tr>

                <?php foreach ($received as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= htmlspecialchars($r['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></td>

                        <td>
                            <span class="stars">
                                <?= str_repeat('★', (int)$r['Rating']) . str_repeat('☆', 5 - (int)$r['Rating']) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($r['Review_Comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                        <td><?= htmlspecialchars($r['Review_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>



<div class="card">
    <h2>Review a Client</h2>

    <?php if (!$toReview): ?>
        <div class="empty">No completed projects are waiting for your review.</div>
    <?php else: ?>
        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label>Completed Project *</label>

                    <select name="assignment_id" required>
                        <option value="">Select project</option>

                        <?php foreach ($toReview as $t): ?>
                            <option value="<?= (int)$t['Assignment_ID'] ?>">
                                <?= htmlspecialchars($t['Project_Title'], ENT_QUOTES, 'UTF-8') ?>
                                — <?= htmlspecialchars($t['Organization_Name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Rating *</label>

                    <select name="rating" required>
                        <option value="">Select rating</option>

                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>">
                                <?= $i ?> - <?= str_repeat('★', $i) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="form-group full">
                <label>Comment</label>
                <textarea name="comment"></textarea>
            </div>

            <button class="btn" type="submit" name="submit_review">
                Submit Review
            </button>
        </form>
    <?php endif; ?>
</div>



<div class="card">
    <h2>Submit a Complaint</h2>

    <p>
        If you have experienced an issue with a client or a completed project,
        you can submit a complaint to the administration for review.
    </p>

    <?php if (!$complaintProjects): ?>

        <div class="empty">
            No completed projects are available for complaint submission.
        </div>

    <?php else: ?>

        <form method="post">

            <div class="form-group full">
                <label>Related Project *</label>

                <select name="complaint_assignment_id" required>
                    <option value="">Select project</option>

                    <?php foreach ($complaintProjects as $p): ?>
                        <option value="<?= (int)$p['Assignment_ID'] ?>">
                            <?= htmlspecialchars($p['Project_Title'], ENT_QUOTES, 'UTF-8') ?>
                            — <?= htmlspecialchars($p['Organization_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group full">
                <label>Complaint Description *</label>

                <textarea
                    name="complaint_description"
                    rows="5"
                    placeholder="Describe the issue you experienced..."
                    required
                ></textarea>
            </div>

            <button class="btn" type="submit" name="submit_complaint">
                Submit Complaint
            </button>

        </form>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
