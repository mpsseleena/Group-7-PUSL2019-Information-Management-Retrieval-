<?php

require_once __DIR__ . "/includes/auth.php";

$client_id = $_SESSION["client_id"];

// Get client details including uploaded profile picture
$sql = "SELECT Client_Name, Organization_Name, Profile_Picture FROM Client WHERE Client_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    die("Client details not found.");
}

// Get profile picture from the main project Images folder
$image_path = dirname(__DIR__) . "/" . $client["Profile_Picture"];

if (!empty($client["Profile_Picture"]) && is_file($image_path)) {
    $profile_picture = "../" . $client["Profile_Picture"];
} else {
    $profile_picture = "../Images/default-profile.png";
}

$stmt = $conn->prepare("SELECT * FROM vw_ClientDashboardStats WHERE Client_ID = ?");
$stmt->execute([$client_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$total_projects = $stats['TotalProjects'] ?? 0;
$open_projects = $stats['OpenProjects'] ?? 0;
$ongoing_projects = $stats['OngoingProjects'] ?? 0;
$completed_projects = $stats['CompletedProjects'] ?? 0;

// Get latest 5 projects
$sql = "SELECT TOP 5 Project_Title, Budget, Deadline, Project_Status FROM Project WHERE Client_ID = ? ORDER BY Created_Date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Client Dashboard | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">AI <span>TASKSPACE</span></div>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php">My Profile</a>
        <a href="post-project.php">Post a Project</a>
        <a href="my-projects.php">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
    </div>

    <div class="main">
        <div class="topbar">
            <div>
                <h1>Client Dashboard</h1>
                <p>Manage your projects and find AI professionals.</p>
            </div>
            <div class="profile">
                <img src="<?php echo htmlspecialchars($profile_picture, ENT_QUOTES, "UTF-8"); ?>" alt="Profile Picture" class="profile-picture">
                <div class="profile-details">
                    <strong><?php echo htmlspecialchars($client["Client_Name"]); ?></strong>
                    <p><?php echo !empty($client["Organization_Name"]) ? htmlspecialchars($client["Organization_Name"]) : "Client Account"; ?></p>
                </div>
            </div>
        </div>

        <div class="cards">
            <div class="card"><p>Total Projects</p><h2><?php echo $total_projects; ?></h2></div>
            <div class="card"><p>Open Projects</p><h2><?php echo $open_projects; ?></h2></div>
            <div class="card"><p>Ongoing Projects</p><h2><?php echo $ongoing_projects; ?></h2></div>
            <div class="card"><p>Completed Projects</p><h2><?php echo $completed_projects; ?></h2></div>
        </div>

        <div class="content">
            <div class="section">
                <h3>Recent Projects</h3>
                <div class="table-container">
                    <table>
                        <tr><th>Project</th><th>Budget</th><th>Deadline</th><th>Status</th></tr>
                        <?php if (count($projects) > 0) { ?>
                            <?php foreach ($projects as $project) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($project["Project_Title"]); ?></td>
                                    <td>Rs. <?php echo number_format($project["Budget"], 2); ?></td>
                                    <td><?php echo htmlspecialchars($project["Deadline"] ?? "Not set"); ?></td>
                                    <td><span class="status"><?php echo htmlspecialchars($project["Project_Status"]); ?></span></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr><td colspan="4">You have not posted any projects yet.</td></tr>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>