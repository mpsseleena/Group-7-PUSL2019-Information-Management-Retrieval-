<?php
require_once 'includes/auth.php';

$flash = null;
$projectId = (int)($_GET['project_id'] ?? $_POST['project_id'] ?? 0);

$stmt = $conn->prepare("SELECT pr.*, c.Organization_Name FROM Project pr JOIN Client c ON c.Client_ID = pr.Client_ID WHERE pr.Project_ID = ?");
$stmt->execute([$projectId]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project || $project['Project_Status'] !== 'Open') {
    header("Location: find-projects.php");
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM Proposal WHERE Project_ID = ? AND Freelancer_ID = ?");
$stmt->execute([$projectId, $freelancerId]);
$alreadyApplied = (int)$stmt->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyApplied) {
    $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
    $duration = filter_var($_POST['duration'] ?? '', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $fileName = null;
    $uploadedPath = null;

    if ($amount === false || $amount < 0 || $duration === false || $duration <= 0 || $description === '') {
        $flash = ['error', 'Enter a valid amount, duration and proposal description.'];
    } elseif (strlen($description) > 1000000) {
        $flash = ['error', 'Your proposal description is too long.'];
    } else {
        if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                $flash = ['error', 'The attachment could not be uploaded. Please try again.'];
            } elseif ($_FILES['file']['size'] > 5 * 1024 * 1024) {
                $flash = ['error', 'The maximum attachment size is 5 MB.'];
            } else {
                $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['pdf', 'doc', 'docx', 'zip', 'png', 'jpg', 'jpeg'];
                if (!in_array($extension, $allowedExtensions, true)) {
                    $flash = ['error', 'Allowed file types: PDF, DOC, DOCX, ZIP, PNG, JPG and JPEG.'];
                } else {
                    $uploadDirectory = __DIR__ . '/uploads/proposals/';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        $flash = ['error', 'The upload directory could not be created.'];
                    } else {
                        $fileName = 'prop_' . $freelancerId . '_' . $projectId . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
                        $uploadedPath = $uploadDirectory . $fileName;
                        if (!move_uploaded_file($_FILES['file']['tmp_name'], $uploadedPath)) {
                            $flash = ['error', 'The attachment could not be saved.'];
                            $fileName = null; $uploadedPath = null;
                        }
                    }
                }
            }
        }

        if (!$flash) {
            try {
                $stmt = $conn->prepare("EXEC sp_Freelancer_SubmitProposal 
                    @ProjectID = :project_id, 
                    @FreelancerID = :freelancer_id, 
                    @ProposedAmount = :amount, 
                    @EstimatedDuration = :duration, 
                    @ProposalDescription = :description, 
                    @ProposalFile = :file_name, 
                    @NewProposalID = :new_proposal_id");
                
                $stmt->bindParam(':new_proposal_id', $newProposalId, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 10);
                
                $stmt->bindParam(':project_id', $projectId);
                $stmt->bindParam(':freelancer_id', $freelancerId);
                $stmt->bindParam(':amount', $amount);
                $stmt->bindParam(':duration', $duration);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':file_name', $fileName);
                
                $stmt->execute();
                
                header("Location: proposals.php?submitted=1");
                exit();
            } catch (PDOException $e) {
                if ($uploadedPath && file_exists($uploadedPath)) { unlink($uploadedPath); }
                $flash = ['error', $e->getMessage()];
            }
        }
    }
}

$pageTitle = 'Submit a Proposal';
$pageSubtitle = 'Tell the client how you will deliver this project.';
$active = 'find-projects';

include 'includes/header.php';
?>

<a class="back" href="find-projects.php">&larr; Back to Find Projects</a>

<div class="card">
    <h2><?= htmlspecialchars($project['Project_Title'], ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="meta">
        <span>Client: <?= htmlspecialchars($project['Organization_Name'], ENT_QUOTES, 'UTF-8') ?></span>
        <span>Budget: <strong>Rs. <?= number_format((float)$project['Budget'], 2) ?></strong></span>
        <span>Deadline: <?= htmlspecialchars($project['Deadline'] ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <p class="desc"><?= nl2br(htmlspecialchars($project['Project_Description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
</div>

<div class="card">
    <h2>Your Proposal</h2>
    <?php if ($alreadyApplied): ?>
        <div class="empty">You have already submitted a proposal for this project. <a href="proposals.php">View your proposals</a></div>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="project_id" value="<?= $projectId ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Proposed Amount (Rs.) *</label>
                    <input type="number" step="0.01" min="0" name="amount" required value="<?= htmlspecialchars($_POST['amount'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Estimated Duration (days) *</label>
                    <input type="number" min="1" name="duration" required value="<?= htmlspecialchars($_POST['duration'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
            <div class="form-group full">
                <label>Proposal Description *</label>
                <textarea name="description" required placeholder="Describe your approach, experience and deliverables..."><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group full">
                <label>Attachment (optional, maximum 5 MB)</label>
                <input type="file" name="file" accept=".pdf,.doc,.docx,.zip,.png,.jpg,.jpeg">
            </div>
            <button class="btn" type="submit">Submit Proposal</button>
        </form>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>