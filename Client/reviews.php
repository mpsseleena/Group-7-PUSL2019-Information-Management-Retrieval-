<?php

require_once __DIR__ . "/includes/auth.php";

$flash = null;

// Submit complaint
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_complaint"])) {

    $assignment_id = (int)($_POST["assignment_id"] ?? 0);
    $description = trim($_POST["complaint_description"] ?? "");

    if ($assignment_id <= 0 || $description === "") {

        $flash = ["error", "Please select a project and enter a complaint description."];

    } else {

        try {

            $check = $conn->prepare("
                SELECT pa.Assignment_ID
                FROM Project_Assignment pa
                INNER JOIN Project p ON pa.Project_ID = p.Project_ID
                WHERE pa.Assignment_ID = ?
                AND p.Client_ID = ?
            ");

            $check->execute([$assignment_id, $client_id]);

            if (!$check->fetch()) {

                $flash = ["error", "Invalid project selection."];

            } else {

                $conn->beginTransaction();

                $idQuery = $conn->query("
                    SELECT ISNULL(MAX(Complaint_ID), 0) + 1
                    FROM Complaint WITH (UPDLOCK, HOLDLOCK)
                ");

                $complaint_id = (int)$idQuery->fetchColumn();

                $insert = $conn->prepare("
                    INSERT INTO Complaint
                    (
                        Complaint_ID,
                        Assignment_ID,
                        Raised_By,
                        Complaint_Description
                    )
                    VALUES (?, ?, 'Client', ?)
                ");

                $insert->execute([
                    $complaint_id,
                    $assignment_id,
                    $description
                ]);

                $conn->commit();

                $flash = ["success", "Your complaint has been submitted successfully."];

            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $flash = ["error", "Unable to submit your complaint. Please try again."];

        }
    }
}

$assignmentQuery = $conn->prepare("
    SELECT
        pa.Assignment_ID,
        p.Project_Title,
        f.Full_Name
    FROM Project_Assignment pa
    INNER JOIN Project p
        ON pa.Project_ID = p.Project_ID
    INNER JOIN Freelancer f
        ON pa.Freelancer_ID = f.Freelancer_ID
    WHERE p.Client_ID = ?
    ORDER BY p.Created_Date DESC
");

$assignmentQuery->execute([$client_id]);

$assignments = $assignmentQuery->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT
            Review.Review_ID,
            Review.Reviewer_Type,
            Review.Rating,
            Review.Review_Comment,
            Review.Review_Date,
            Project.Project_Title,
            Freelancer.Full_Name
        FROM Review
        INNER JOIN Project_Assignment
            ON Review.Assignment_ID = Project_Assignment.Assignment_ID
        INNER JOIN Project
            ON Project_Assignment.Project_ID = Project.Project_ID
        INNER JOIN Freelancer
            ON Project_Assignment.Freelancer_ID = Freelancer.Freelancer_ID
        WHERE Project.Client_ID = ?
        ORDER BY Review.Review_Date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Calculate review statistics
$totalReviews = count($reviews);

$totalRating = 0;

foreach ($reviews as $review) {
    $totalRating += (int)$review["Rating"];
}

$averageRating = $totalReviews > 0
    ? $totalRating / $totalReviews
    : 0;


$complaintQuery = $conn->prepare("
    SELECT
        c.Complaint_ID,
        c.Complaint_Description,
        c.Complaint_Date,
        c.Complaint_Status,
        p.Project_Title,
        f.Full_Name
    FROM Complaint c
    INNER JOIN Project_Assignment pa
        ON c.Assignment_ID = pa.Assignment_ID
    INNER JOIN Project p
        ON pa.Project_ID = p.Project_ID
    INNER JOIN Freelancer f
        ON pa.Freelancer_ID = f.Freelancer_ID
    WHERE p.Client_ID = ?
      AND c.Raised_By = 'Client'
    ORDER BY c.Complaint_Date DESC, c.Complaint_ID DESC
");

$complaintQuery->execute([$client_id]);

$complaints = $complaintQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reviews | AI TASKSPACE</title>

    <link rel="stylesheet" href="assets/client.css">

</head>

<body>

    <!-- Sidebar -->

    <div class="sidebar">

        <div class="logo">AI <span>TASKSPACE</span></div>

        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php">My Profile</a>
        <a href="post-project.php">Post a Project</a>
        <a href="my-projects.php">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php" class="active">Reviews</a>
        <a href="logout.php">Logout</a>

    </div>


    <!-- Main Content -->

    <div class="main">

        <?php if ($flash): ?>

            <div class="<?= htmlspecialchars($flash[0]) ?>">
                <?= htmlspecialchars($flash[1]) ?>
            </div>

        <?php endif; ?>


        <div class="topbar">

            <div>

                <h1>Reviews</h1>

                <p>View feedback and ratings related to your projects.</p>

            </div>

            <a href="submit-review.php" class="review-btn">
                Submit a Review
            </a>

        </div>


        <!-- Summary Cards -->

        <div class="cards">

            <div class="card">

                <p>Total Reviews</p>

                <h2><?= $totalReviews ?></h2>

            </div>

            <div class="card">

                <p>Average Rating</p>

                <h2><?= number_format($averageRating, 1) ?> / 5</h2>

            </div>

            <div class="card">

                <p>My Complaints</p>

                <h2><?= count($complaints) ?></h2>

            </div>

        </div>


        <!-- Reviews Table -->

        <div class="section">

            <h3>Project Reviews</h3>

            <?php if ($totalReviews > 0): ?>

                <table>

                    <thead>

                        <tr>
                            <th>Review ID</th>
                            <th>Project</th>
                            <th>Freelancer</th>
                            <th>Reviewer Type</th>
                            <th>Rating</th>
                            <th>Review Comment</th>
                            <th>Review Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($reviews as $review): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars((string)$review["Review_ID"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($review["Project_Title"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($review["Full_Name"]) ?>
                                </td>

                                <td>
                                    <span class="review-type">
                                        <?= htmlspecialchars($review["Reviewer_Type"]) ?>
                                    </span>
                                </td>

                                <td class="rating">

                                    <?php
                                    echo str_repeat("*", (int)$review["Rating"]);
                                    echo " (" . (int)$review["Rating"] . "/5)";
                                    ?>

                                </td>

                                <td>
                                    <?= nl2br(htmlspecialchars($review["Review_Comment"] ?? "")) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($review["Review_Date"] ?? "") ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="empty-message">
                    <p>No reviews are available for your projects yet.</p>
                </div>

            <?php endif; ?>

        </div>


        <!-- Submit Complaint Form -->

        <div class="section">

            <h3>Submit a Complaint</h3>

            <p>
                Report any issues related to your projects or assigned freelancers.
            </p>

            <?php if (count($assignments) > 0): ?>

                <form method="POST" action="reviews.php">

                    <div class="form-group">

                        <label for="assignment_id">Select Project *</label>

                        <select name="assignment_id" id="assignment_id" required>

                            <option value="">-- Select a Project --</option>

                            <?php foreach ($assignments as $assignment): ?>

                                <option value="<?= (int)$assignment["Assignment_ID"] ?>">

                                    <?= htmlspecialchars(
                                        $assignment["Project_Title"] .
                                        " - " .
                                        $assignment["Full_Name"]
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="complaint_description">
                            Complaint Description *
                        </label>

                        <textarea
                            name="complaint_description"
                            id="complaint_description"
                            rows="5"
                            required
                            placeholder="Describe your complaint here..."
                        ></textarea>

                    </div>


                    <button
                        type="submit"
                        name="submit_complaint"
                        value="1"
                        class="review-btn"
                    >
                        Submit Complaint
                    </button>

                </form>

            <?php else: ?>

                <div class="empty-message">

                    <p>
                        You need an assigned freelancer before submitting a complaint.
                    </p>

                </div>

            <?php endif; ?>

        </div>


       