<?php

require_once 'includes/auth.php';

$message = "";
$new_project_id = null;

$sql = "SELECT Organization_Name FROM Client WHERE Client_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $budget = $_POST["budget"];
    $start_date = $_POST["start_date"] ?: null;
    $deadline = $_POST["deadline"] ?: null;
    $file_path = null;

    if ($title == "" || $description == "" || $budget === "") {
        $message = "Please fill in all required fields.";
    } elseif (!is_numeric($budget) || $budget < 0) {
        $message = "Please enter a valid budget.";
    } elseif ($start_date && $deadline && $deadline < $start_date) {
        $message = "Deadline cannot be before the start date.";
    } else {

        if (!empty($_FILES["project_file"]["name"])) {

            $allowed_types = ["pdf", "doc", "docx"];
            $file_name = $_FILES["project_file"]["name"];
            $file_tmp = $_FILES["project_file"]["tmp_name"];
            $file_size = $_FILES["project_file"]["size"];
            $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if (!in_array($extension, $allowed_types)) {
                $message = "Only PDF, DOC and DOCX files are allowed.";
            } elseif ($file_size > 5 * 1024 * 1024) {
                $message = "File size must be less than 5MB.";
            } else {

                $upload_folder = __DIR__ . "/../uploads/";

                if (!is_dir($upload_folder)) {
                    mkdir($upload_folder, 0777, true);
                }

                $new_file_name = uniqid() . "." . $extension;

                if (move_uploaded_file($file_tmp, $upload_folder . $new_file_name)) {
                    $file_path = "uploads/" . $new_file_name;
                } else {
                    $message = "File upload failed.";
                }
            }
        }

        if ($message == "") {

            try {
                // Notice: The word "OUTPUT" is REMOVED from the SQL string
                $stmt = $conn->prepare("EXEC sp_Client_CreateProject 
                    @ClientID = :client_id, 
                    @Title = :title, 
                    @Description = :description, 
                    @ProjectFile = :file_path, 
                    @Budget = :budget, 
                    @StartDate = :start_date, 
                    @Deadline = :deadline, 
                    @NewProjectID = :new_project_id");
                
                // The PDO::PARAM_INPUT_OUTPUT constant tells the driver it is an output parameter
                $stmt->bindParam(':new_project_id', $new_project_id, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 10);
                
                $stmt->bindParam(':client_id', $client_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':file_path', $file_path);
                $stmt->bindParam(':budget', $budget);
                $stmt->bindParam(':start_date', $start_date);
                $stmt->bindParam(':deadline', $deadline);
                
                $stmt->execute();
                
                $message = "Project posted successfully!";

            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Post a Project | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">AI <span>TASKSPACE</span></div>
        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php">My Profile</a>
        <a href="post-project.php" class="active">Post a Project</a>
        <a href="my-projects.php">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main">
        <div class="topbar">
            <div><h1>Post a Project</h1><p>Find the right AI professional for your project.</p></div>
            <div class="profile">Welcome, <strong><?php echo htmlspecialchars($client["Organization_Name"] ?? "Client"); ?></strong></div>
        </div>

        <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>

        <div class="form-section">
            <h2>Project Details</h2>
            <p>Provide the details of the project you want to post.</p>

            <?php if ($message != "") { ?>
                <div class="message">
                    <?php echo htmlspecialchars($message); ?>
                    <?php if ($new_project_id) { ?>
                        <a class="file-link" href="project-requirements.php?project_id=<?php echo (int)$new_project_id; ?>">Add required skills &rarr;</a>
                    <?php } ?>
                </div>
            <?php } ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Project Title *</label>
                    <input type="text" name="title" placeholder="Enter your project title" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label>Project Description *</label>
                    <textarea name="description" placeholder="Describe your project requirements..." required></textarea>
                </div>
                <div class="form-group">
                    <label>Project Budget (Rs.) *</label>
                    <input type="number" name="budget" placeholder="Enter your budget" min="0" step="0.01" required>
                </div>
                <div class="date-row">
                    <div class="form-group"><label>Start Date</label><input type="date" name="start_date"></div>
                    <div class="form-group"><label>Deadline</label><input type="date" name="deadline"></div>
                </div>
                <div class="form-group">
                    <label>Upload Project Document (Optional)</label>
                    <input type="file" name="project_file" accept=".pdf,.doc,.docx">
                    <small>PDF, DOC or DOCX files. Maximum size: 5MB.</small>
                </div>
                <button type="submit" class="submit-btn">Post Project</button>
            </form>
        </div>
    </div>
</body>
</html>