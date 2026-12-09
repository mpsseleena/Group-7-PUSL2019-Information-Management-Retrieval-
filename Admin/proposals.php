<?php

require_once __DIR__ . "/includes/auth.php";

$success = "";
$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle Accept / Reject actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {

        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        $action = $_POST['action'] ?? '';

        if ($proposalId > 0 && in_array($action, ['accept', 'reject'], true)) {

            try {

                if ($action === 'accept') {

                    $conn->beginTransaction();

                    // Get proposal details
                    $stmt = $conn->prepare("
                        SELECT Project_ID, Freelancer_ID, Proposal_Status
                        FROM Proposal WITH (UPDLOCK, HOLDLOCK)
                        WHERE Proposal_ID = ?
                    ");
                    $stmt->execute([$proposalId]);

                    $proposal = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$proposal) {
                        throw new Exception("Proposal not found.");
                    }

                    if ($proposal['Proposal_Status'] !== 'Pending') {
                        throw new Exception("This proposal has already been processed.");
                    }

                    // Check project status
                    $stmt = $conn->prepare("
                        SELECT Project_Status
                        FROM Project
                        WHERE Project_ID = ?
                    ");
                    $stmt->execute([$proposal['Project_ID']]);

                    $projectStatus = $stmt->fetchColumn();

                    if ($projectStatus !== 'Open') {
                        throw new Exception("This project is no longer open for assignment.");
                    }

                    // Check existing assignment
                    $stmt = $conn->prepare("
                        SELECT Assignment_ID
                        FROM Project_Assignment WITH (UPDLOCK, HOLDLOCK)
                        WHERE Project_ID = ?
                    ");
                    $stmt->execute([$proposal['Project_ID']]);

                    if ($stmt->fetch()) {
                        throw new Exception("This project already has an assigned freelancer.");
                    }

                    // Generate Assignment ID
                    $stmt = $conn->query("
                        SELECT ISNULL(MAX(Assignment_ID), 0) + 1
                        FROM Project_Assignment WITH (TABLOCKX, HOLDLOCK)
                    ");

                    $assignmentId = $stmt->fetchColumn();

                    // Create project assignment
                    $stmt = $conn->prepare("
                        INSERT INTO Project_Assignment
                        (Assignment_ID, Project_ID, Freelancer_ID, Proposal_ID, Assignment_Status)
                        VALUES (?, ?, ?, ?, 'Active')
                    ");

                    $stmt->execute([
                        $assignmentId,
                        $proposal['Project_ID'],
                        $proposal['Freelancer_ID'],
                        $proposalId
                    ]);

                    // Update proposal status
                    $stmt = $conn->prepare("
                        UPDATE Proposal
                        SET Proposal_Status = 'Accepted'
                        WHERE Proposal_ID = ?
                    ");

                    $stmt->execute([$proposalId]);

                    // Update project status
                    $stmt = $conn->prepare("
                        UPDATE Project
                        SET Project_Status = 'In Progress'
                        WHERE Project_ID = ?
                    ");

                    $stmt->execute([$proposal['Project_ID']]);

                    $conn->commit();

                    $success = "Proposal accepted and freelancer assigned successfully.";

                } else {

                    // Reject proposal
                    $stmt = $conn->prepare("
                        UPDATE Proposal
                        SET Proposal_Status = 'Rejected'
                        WHERE Proposal_ID = ?
                        AND Proposal_Status = 'Pending'
                    ");

                    $stmt->execute([$proposalId]);

                    if ($stmt->rowCount() > 0) {
                        $success = "Proposal rejected successfully.";
                    } else {
                        throw new Exception("Proposal not found or already processed.");
                    }
                }

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();
            }

        } else {
            $error = "Invalid action.";
        }
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'All';

$allowedStatuses = ['All', 'Pending', 'Accepted', 'Rejected', 'Withdrawn'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'All';
}

// Get proposals
$sql = "
    SELECT
        Proposal.Proposal_ID,
        Proposal.Proposed_Amount,
        Proposal.Estimated_Duration,
        Proposal.Proposal_Description,
        Proposal.Proposal_File,
        Proposal.Submission_Date,
        Proposal.Proposal_Status,

        Project.Project_Title,
        Project.Budget,

        Freelancer.Full_Name,
        Freelancer.Email,

        Client.Organization_Name,

        Project_Assignment.Assignment_ID

    FROM Proposal

    INNER JOIN Project
        ON Proposal.Project_ID = Project.Project_ID

    INNER JOIN Freelancer
        ON Proposal.Freelancer_ID = Freelancer.Freelancer_ID

    INNER JOIN Client
        ON Project.Client_ID = Client.Client_ID

    LEFT JOIN Project_Assignment
        ON Proposal.Proposal_ID = Project_Assignment.Proposal_ID

    WHERE 1 = 1
";

$params = [];

// Search
if ($search !== '') {

    $sql .= "
        AND (
            Project.Project_Title LIKE ?
            OR Freelancer.Full_Name LIKE ?
            OR Freelancer.Email LIKE ?
            OR Client.Organization_Name LIKE ?
        )
    ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Filter by status
if ($status !== 'All') {
    $sql .= " AND Proposal.Proposal_Status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY Proposal.Submission_Date DESC, Proposal.Proposal_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get proposal statistics
$stmt = $conn->query("
    SELECT
        COUNT(*) AS Total,
        SUM(CASE WHEN Proposal_Status = 'Pending' THEN 1 ELSE 0 END) AS Pending,
        SUM(CASE WHEN Proposal_Status = 'Accepted' THEN 1 ELSE 0 END) AS Accepted,
        SUM(CASE WHEN Proposal_Status = 'Rejected' THEN 1 ELSE 0 END) AS Rejected
    FROM Proposal
");

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$nTotal = (int)($stats['Total'] ?? 0);
$nPending = (int)($stats['Pending'] ?? 0);
$nAccepted = (int)($stats['Accepted'] ?? 0);
$nRejected = (int)($stats['Rejected'] ?? 0);

$pageTitle = 'Manage Proposals';
$pageSubtitle = 'View and manage freelancer proposals.';
$active = 'proposals';

include __DIR__ . '/includes/header.php';
?>

<!-- Proposal Statistics -->

<div class="stats">

    <div class="stat">
        <div class="label">Total Proposals</div>
        <div class="value"><?= $nTotal ?></div>
    </div>

    <div class="stat">
        <div class="label">Pending Proposals</div>
        <div class="value"><?= $nPending ?></div>
    </div>

    <div class="stat">
        <div class="label">Accepted Proposals</div>
        <div class="value"><?= $nAccepted ?></div>
    </div>

    <div class="stat">
        <div class="label">Rejected Proposals</div>
        <div class="value"><?= $nRejected ?></div>
    </div>

</div>


<!-- Success and Error Messages -->

<?php if ($success): ?>
    <div class="alert success">
        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert error">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>


<!-- Search and Filter -->

<div class="card">

    <h2>Search Proposals</h2>

    <form method="GET" class="toolbar">

        <input
            type="text"
            name="search"
            placeholder="Search project, freelancer or client..."
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >

        <select name="status" style="max-width:200px;">

            <option value="All" <?= $status === 'All' ? 'selected' : '' ?>>
                All Statuses
            </option>

            <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>
                Pending
            </option>

            <option value="Accepted" <?= $status === 'Accepted' ? 'selected' : '' ?>>
                Accepted
            </option>

            <option value="Rejected" <?= $status === 'Rejected' ? 'selected' : '' ?>>
                Rejected
            </option>

            <option value="Withdrawn" <?= $status === 'Withdrawn' ? 'selected' : '' ?>>
                Withdrawn
            </option>

        </select>

        <button type="submit" class="btn">Search</button>

        <a href="proposals.php" class="btn btn-outline">Reset</a>

    </form>

</div>


<!-- All Proposals -->

<div class="card">

    <h2>All Freelancer Proposals</h2>

    <?php if (empty($proposals)): ?>

        <div class="empty">
            No proposals found.
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Project</th>
                    <th>Client</th>
                    <th>Freelancer</th>
                    <th>Proposed Amount</th>
                    <th>Duration</th>
                    <th>Proposal Details</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php foreach ($proposals as $p): ?>

                    <?php
                    $proposalStatus = (string)$p['Proposal_Status'];

                    $statusClass = strtolower(
                        str_replace(' ', '-', $proposalStatus)
                    );

                    $statusClass = preg_replace(
                        '/[^a-z0-9_-]/',
                        '',
                        $statusClass
                    );
                    ?>

                    <tr>

                        <td>
                            <?= (int)$p['Proposal_ID'] ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($p['Project_Title'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <br>
                            <small>
                                Budget: Rs. <?= number_format((float)$p['Budget'], 2) ?>
                            </small>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['Organization_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['Full_Name'], ENT_QUOTES, 'UTF-8') ?>
                            <br>
                            <small>
                                <?= htmlspecialchars($p['Email'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        </td>

                        <td>
                            Rs. <?= number_format((float)$p['Proposed_Amount'], 2) ?>
                        </td>

                        <td>
                            <?= (int)$p['Estimated_Duration'] ?> days
                        </td>

                        <td>

                            <details>

                                <summary>View Details</summary>

                                <div class="desc" style="margin-top:10px;">
                                    <?= nl2br(htmlspecialchars($p['Proposal_Description'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                                </div>

                                <?php if (!empty($p['Proposal_File'])): ?>

                                    <p style="margin-top:10px;font-size:12px;">

                                        <a
                                            href="../<?= htmlspecialchars(ltrim($p['Proposal_File'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            View Attachment
                                        </a>

                                    </p>

                                <?php endif; ?>

                            </details>

                        </td>

                        <td>
                            <?= htmlspecialchars($p['Submission_Date'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>

                            <span class="badge badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($proposalStatus, ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </td>

                        <td>

                            <?php if ($proposalStatus === 'Pending'): ?>

                                <form method="POST"
                                      style="margin-bottom:6px;"
                                      onsubmit="return confirm('Are you sure you want to accept this proposal?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                    <input type="hidden" name="proposal_id"
                                           value="<?= (int)$p['Proposal_ID'] ?>">

                                    <input type="hidden" name="action" value="accept">

                                    <button type="submit" class="btn btn-sm">
                                        Accept
                                    </button>

                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to reject this proposal?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                    <input type="hidden" name="proposal_id"
                                           value="<?= (int)$p['Proposal_ID'] ?>">

                                    <input type="hidden" name="action" value="reject">

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Reject
                                    </button>

                                </form>

                            <?php elseif ($proposalStatus === 'Accepted'): ?>

                                <span class="badge badge-active">
                                    Assigned
                                </span>

                            <?php else: ?>

                                <span style="color:#6b7a72;font-size:12px;">
                                    No actions
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
