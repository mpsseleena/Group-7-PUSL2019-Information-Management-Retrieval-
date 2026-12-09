<?php

require_once __DIR__ . "/includes/auth.php";

if (empty($_SESSION["csrf_token"])) { $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $message = ""; $messageType = "error";
    try {
        if (!isset($_POST["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])) {
            throw new Exception("Invalid request. Please try again.");
        }
        $proposal_id = (int)($_POST["proposal_id"] ?? 0);
        $action = $_POST["action"] ?? "";

        if ($proposal_id <= 0 || !in_array($action, ["accept", "reject"], true)) {
            throw new Exception("Invalid proposal action.");
        }

        if ($action === "accept") {
            $stmt = $conn->prepare("EXEC sp_Client_AcceptProposal @ProposalID = ?, @ClientID = ?");
            $stmt->execute([$proposal_id, $client_id]);
            $message = "Proposal accepted successfully. The project has been assigned and a pending payment has been created.";
        } else {
            $stmt = $conn->prepare("EXEC sp_Client_RejectProposal @ProposalID = ?, @ClientID = ?");
            $stmt->execute([$proposal_id, $client_id]);
            $message = "Proposal rejected successfully.";
        }
        $messageType = "success";
    } catch (PDOException $e) {
        $message = $e->getMessage();
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
    $_SESSION["proposal_message"] = $message;
    $_SESSION["proposal_message_type"] = $messageType;
    header("Location: proposals.php"); exit();
}

$conn->beginTransaction();
try {
    $sql = "
        ;WITH MissingPayments AS (
            SELECT PA.Assignment_ID, PRP.Proposed_Amount
            FROM Project_Assignment PA
            INNER JOIN Proposal PRP ON PA.Proposal_ID = PRP.Proposal_ID
            INNER JOIN Project PR ON PA.Project_ID = PR.Project_ID
            WHERE PR.Client_ID = ? AND PRP.Proposal_Status = 'Accepted' AND PRP.Proposed_Amount > 0
              AND NOT EXISTS (SELECT 1 FROM Payment PAY WHERE PAY.Assignment_ID = PA.Assignment_ID)
        )
        INSERT INTO Payment (Payment_ID, Assignment_ID, Amount, Payment_Status)
        SELECT (SELECT ISNULL(MAX(Payment_ID), 0) FROM Payment WITH (TABLOCKX, HOLDLOCK)) + ROW_NUMBER() OVER (ORDER BY Assignment_ID),
               Assignment_ID, Proposed_Amount, 'Pending'
        FROM MissingPayments
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$client_id]);
    $conn->commit();
} catch (PDOException $e) {
    if ($conn->inTransaction()) { $conn->rollBack(); }
    throw $e;
}

$message = $_SESSION["proposal_message"] ?? "";
$messageType = $_SESSION["proposal_message_type"] ?? "";
unset($_SESSION["proposal_message"]); unset($_SESSION["proposal_message_type"]);

$stmt = $conn->prepare("SELECT * FROM vw_ClientProposals WHERE Client_ID = ? ORDER BY Submission_Date DESC");
$stmt->execute([$client_id]);
$proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalProposals = count($proposals);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposals | AI TASKSPACE</title>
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
        <a href="proposals.php" class="active">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main">
        <div class="topbar">
            <div><h1>Project Proposals</h1><p>View and manage proposals submitted by freelancers.</p></div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="<?php echo $messageType === 'success' ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="summary-card">
            <p>Total Proposals Received</p>
            <h2><?php echo $totalProposals; ?></h2>
        </div>

        <div class="section">
            <h3>Received Proposals</h3>
            <?php if ($totalProposals > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Proposal ID</th><th>Project</th><th>Freelancer</th><th>Proposed Amount</th><th>Duration</th><th>Description</th><th>Submission Date</th><th>Status</th><th>Project File</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proposals as $proposal): ?>
                                <?php 
                                    // Extract status values and trim to avoid hidden space bugs
                                    $status = trim($proposal["Proposal_Status"] ?? ""); 
                                    $projStatus = trim($proposal["Project_Status"] ?? ""); 
                                    $statusClass = strtolower(str_replace(" ", "-", $status)); 
                                    
                                    // Debugging visual: If you still don't see buttons, uncomment the line below to see exactly what the DB is sending
                                    // echo "<script>console.log('Proposal Status: " . $status . " | Project Status: " . $projStatus . "');</script>";
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string)$proposal["Proposal_ID"]); ?></td>
                                    <td><?php echo htmlspecialchars($proposal["Project_Title"]); ?></td>
                                    <td><?php echo htmlspecialchars($proposal["Full_Name"]); ?></td>
                                    <td>Rs. <?php echo number_format((float)$proposal["Proposed_Amount"], 2); ?></td>
                                    <td><?php echo htmlspecialchars((string)$proposal["Estimated_Duration"]); ?> days</td>
                                    <td class="description"><?php echo nl2br(htmlspecialchars($proposal["Proposal_Description"] ?? "")); ?></td>
                                    <td><?php echo htmlspecialchars($proposal["Submission_Date"] ?? ""); ?></td>
                                    <td><span class="status <?php echo htmlspecialchars($statusClass); ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                    <td>
                                        <?php if (!empty($proposal["Project_File"])): ?>
                                            <a class="file-link" href="<?php echo htmlspecialchars("../" . $proposal["Project_File"]); ?>" target="_blank" rel="noopener noreferrer">View File</a>
                                        <?php else: ?> Not uploaded <?php endif; ?>
                                    </td>
                                    <td class="action-cell">
                                        <?php if ($status === "Pending"): ?>
                                            <!-- We allow the button if the proposal is pending. The SP will block it if the project isn't open. -->
                                            <form method="POST" class="proposal-action-form" onsubmit="return confirm('Are you sure you want to accept this proposal? A pending payment will also be created.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                                                <input type="hidden" name="proposal_id" value="<?php echo (int)$proposal["Proposal_ID"]; ?>">
                                                <button type="submit" name="action" value="accept" class="accept-btn">Accept</button>
                                            </form>
                                            <form method="POST" class="proposal-action-form" onsubmit="return confirm('Are you sure you want to reject this proposal?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                                                <input type="hidden" name="proposal_id" value="<?php echo (int)$proposal["Proposal_ID"]; ?>">
                                                <button type="submit" name="action" value="reject" class="reject-btn">Reject</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="no-action">No actions available</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-message"><p>No proposals have been received for your projects yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>