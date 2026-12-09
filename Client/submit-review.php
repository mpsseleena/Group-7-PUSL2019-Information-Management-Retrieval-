
<?php

require_once __DIR__ . "/includes/auth.php";

$client_id = $_SESSION["client_id"];


// CSRF token
if (empty($_SESSION["review_token"])) {
    $_SESSION["review_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $assignment_id = filter_input(INPUT_POST, "assignment_id", FILTER_VALIDATE_INT);
    $rating = filter_input(INPUT_POST, "rating", FILTER_VALIDATE_INT);
    $comment = trim($_POST["review_comment"] ?? "");
    $token = $_POST["review_token"] ?? "";

    if (!hash_equals($_SESSION["review_token"], $token)) {

        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } elseif (!$assignment_id || !$rating || $rating < 1 || $rating > 5) {

        $message = "Please select a completed project and a valid rating.";
        $message_type = "error";

    } elseif ($comment === "") {

        $message = "Please enter a review comment.";
        $message_type = "error";

    } else {

        try {

            $conn->beginTransaction();

            $sql = "
                SELECT PA.Assignment_ID
                FROM Project_Assignment PA
                INNER JOIN Project P
                    ON PA.Project_ID = P.Project_ID
                WHERE PA.Assignment_ID = ?
                  AND P.Client_ID = ?
                  AND PA.Assignment_Status = 'Completed'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM Review R
                      WHERE R.Assignment_ID = PA.Assignment_ID
                        AND R.Reviewer_Type = 'Client'
                  )
            ";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$assignment_id, $client_id]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {

                $conn->rollBack();

                $message = "This project is not available for review, or you have already reviewed it.";
                $message_type = "error";

            } else {

                $stmt = $conn->query("
                    SELECT ISNULL(MAX(Review_ID), 0) + 1
                    FROM Review WITH (UPDLOCK, HOLDLOCK)
                ");

                $review_id = (int)$stmt->fetchColumn();

                // Insert review
                $sql = "
                    INSERT INTO Review (
                        Review_ID,
                        Assignment_ID,
                        Reviewer_Type,
                        Rating,
                        Review_Comment,
                        Review_Date
                    )
                    VALUES (?, ?, 'Client', ?, ?, GETDATE())
                ";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $review_id,
                    $assignment_id,
                    $rating,
                    $comment
                ]);

                $conn->commit();

                $_SESSION["review_token"] = bin2hex(random_bytes(32));

                header("Location: reviews.php?posted=1");
                exit();

            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Unable to submit your review. Please try again.";
            $message_type = "error";

        }

    }

}

$sql = "
    SELECT
        PA.Assignment_ID,
        P.Project_Title,
        F.Full_Name
    FROM Project_Assignment PA
    INNER JOIN Project P
        ON PA.Project_ID = P.Project_ID
    INNER JOIN Freelancer F
        ON PA.Freelancer_ID = F.Freelancer_ID
    WHERE P.Client_ID = ?
      AND PA.Assignment_Status = 'Completed'
      AND NOT EXISTS (
          SELECT 1
          FROM Review R
          WHERE R.Assignment_ID = PA.Assignment_ID
            AND R.Reviewer_Type = 'Client'
      )
    ORDER BY PA.Assigned_Date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Submit a Review | AI TASKSPACE</title>

    <link rel="stylesheet" href="assets/client.css">


</head>

<body>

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
        <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">Logout</a>

    </div>


    <div class="main">

        <div class="topbar">

            <div>

                <h1>Submit a Review</h1>

                <p>Share your experience with a freelancer.</p>

            </div>

        </div>


        <div class="section">

            <h3>Review a Freelancer</h3>

            <?php if ($message !== "") { ?>

                <div class="review-message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>


            <?php if (count($assignments) > 0) { ?>

                <form method="POST" class="review-form">

                    <input
                        type="hidden"
                        name="review_token"
                        value="<?php echo htmlspecialchars($_SESSION["review_token"]); ?>"
                    >

                    <label for="assignment_id">Select Completed Project</label>

                    <select name="assignment_id" id="assignment_id" required>

                        <option value="">Select a project</option>

                        <?php foreach ($assignments as $assignment) { ?>

                            <option value="<?php echo (int)$assignment["Assignment_ID"]; ?>">

                                <?php
                                echo htmlspecialchars(
                                    $assignment["Project_Title"] .
                                    " - " .
                                    $assignment["Full_Name"]
                                );
                                ?>

                            </option>

                        <?php } ?>

                    </select>


                    <label for="rating">Rating</label>

                    <select name="rating" id="rating" required>

                        <option value="">Select a rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>

                    </select>


                    <label for="review_comment">Review Comment</label>

                    <textarea
                        name="review_comment"
                        id="review_comment"
                        placeholder="Write about your experience working with this freelancer..."
                        required
                    ></textarea>


                    <button type="submit">
                        Submit Review
                    </button>

                </form>

            <?php } else { ?>

                <div class="empty-message">

                    <h3>No Projects Available for Review</h3>

                    <p>
                        You can submit a review after one of your assigned projects
                        has been marked as completed. You can only review each
                        completed assignment once.
                    </p>

                </div>

            <?php } ?>

        </div>

    </div>

</body>

</html>
