<?php

require_once 'includes/auth.php';

$sql = "SELECT Project_ID, Project_Title, Project_Description, Budget, Deadline, Project_Status, Created_Date
        FROM Project WHERE Client_ID = ? ORDER BY Created_Date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Projects | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">AI <span>TASKSPACE</span></div>
        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php">My Profile</a>
        <a href="post-project.php">Post a Project</a>
        <a href="my-projects.php" class="active">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main">
        <div class="topbar">
            <div><h1>My Projects</h1><p>View and manage all the projects you have posted.</p></div>
            <a href="post-project.php" class="post-btn">+ Post New Project</a>
        </div>

        <div class="section">
            <h3>All Projects</h3>
            <div class="table-container">
                <table>
                    <tr><th>Project ID</th><th>Project Title</th><th>Description</th><th>Budget</th><th>Deadline</th><th>Status</th><th>Created Date</th><th>Requirements</th></tr>
                    <?php if (count($projects) > 0) { ?>
                        <?php foreach ($projects as $project) { ?>
                            <?php
                                $status_class = "open";
                                if ($project["Project_Status"] == "In Progress") { $status_class = "progress"; }
                                elseif ($project["Project_Status"] == "Completed") { $status_class = "completed"; }
                                elseif ($project["Project_Status"] == "Cancelled") { $status_class = "cancelled"; }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($project["Project_ID"]); ?></td>
                                <td><strong><?php echo htmlspecialchars($project["Project_Title"]); ?></strong></td>
                                <td class="description"><?php echo htmlspecialchars($project["Project_Description"]); ?></td>
                                <td>Rs. <?php echo number_format($project["Budget"], 2); ?></td>
                                <td><?php echo htmlspecialchars($project["Deadline"] ?? "Not set"); ?></td>
                                <td><span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($project["Project_Status"]); ?></span></td>
                                <td><?php echo htmlspecialchars($project["Created_Date"]); ?></td>
                                <td><a class="file-link" href="project-requirements.php?project_id=<?php echo (int)$project["Project_ID"]; ?>">Manage</a></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr><td colspan="8" class="no-projects">You have not posted any projects yet.<br><br>Start by posting your first project!</td></tr>
                    <?php } ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>