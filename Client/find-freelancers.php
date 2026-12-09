<?php

require_once __DIR__ . "/includes/auth.php";

$client_id = $_SESSION["client_id"];

$sql = "SELECT Client_Name, Organization_Name, Profile_Picture FROM Client WHERE Client_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) { die("Client details not found."); }

$client_image_path = dirname(__DIR__) . "/" . $client["Profile_Picture"];

$profile_picture = !empty($client["Profile_Picture"]) && is_file($client_image_path)
    ? "../" . $client["Profile_Picture"]
    : "../Images/default-profile.png";

$search = trim($_GET["search"] ?? "");
$skill_id = $_GET["skill_id"] ?? "";

$sql = "SELECT Skill_ID, Skill_Name FROM AI_Skill ORDER BY Skill_Name";
$stmt = $conn->query($sql);
$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);


$sql = "SELECT * FROM vw_ClientFindFreelancers WHERE 1 = 1";


$params = [];

if ($search !== "") {
    $sql .= " AND (Full_Name LIKE ? OR Location LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

if ($skill_id !== "" && ctype_digit((string)$skill_id)) {
    $sql .= " AND EXISTS (SELECT 1 FROM Freelancer_Skill FS WHERE FS.Freelancer_ID = vw_ClientFindFreelancers.Freelancer_ID AND FS.Skill_ID = ?)";
    $params[] = (int)$skill_id;
}

$sql .= " ORDER BY Full_Name";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$freelancers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get skills for each freelancer
foreach ($freelancers as &$freelancer) {
    $skill_sql = "SELECT AI.Skill_Name FROM Freelancer_Skill FS INNER JOIN AI_Skill AI ON FS.Skill_ID = AI.Skill_ID WHERE FS.Freelancer_ID = ? ORDER BY AI.Skill_Name";
    $skill_stmt = $conn->prepare($skill_sql);
    $skill_stmt->execute([$freelancer["Freelancer_ID"]]);
    $freelancer["Skills"] = $skill_stmt->fetchAll(PDO::FETCH_COLUMN);
}
unset($freelancer);

function getPortfolioUrl($url) {
    $url = trim($url);
    if ($url === "") return "";
    if (!preg_match("~^https?://~i", $url)) { $url = "https://" . $url; }
    $parts = parse_url($url);
    if (!$parts || empty($parts["host"]) || !in_array(strtolower($parts["scheme"] ?? ""), ["http", "https"])) return "";
    return $url;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Find Freelancers | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">AI <span>TASKSPACE</span></div>
        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php" class="active">Find Freelancers</a>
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
            <div><h1>Find Freelancers</h1><p>Discover AI professionals for your projects.</p></div>
            <div class="profile">
                <img src="<?php echo htmlspecialchars($profile_picture, ENT_QUOTES, "UTF-8"); ?>" alt="Profile Picture" class="profile-picture">
                <div class="profile-details">
                    <strong><?php echo htmlspecialchars($client["Client_Name"]); ?></strong>
                    <p><?php echo !empty($client["Organization_Name"]) ? htmlspecialchars($client["Organization_Name"]) : "Client Account"; ?></p>
                </div>
            </div>
        </div>

        <div class="search-section">
            <h3>Search AI Professionals</h3>
            <form method="GET" action="find-freelancers.php" class="search-form">
                <input type="text" name="search" placeholder="Search by name or location" value="<?php echo htmlspecialchars($search); ?>">
                <select name="skill_id">
                    <option value="">All Skills</option>
                    <?php foreach ($skills as $skill) { ?>
                        <option value="<?php echo $skill["Skill_ID"]; ?>" <?php echo ((string)$skill_id === (string)$skill["Skill_ID"]) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($skill["Skill_Name"]); ?>
                        </option>
                    <?php } ?>
                </select>
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="section">
            <h3>Available Freelancers</h3>
            <p class="results-count"><?php echo count($freelancers); ?> freelancer(s) found.</p>
            <?php if (count($freelancers) > 0) { ?>
                <div class="freelancer-grid">
                    <?php foreach ($freelancers as $freelancer) { ?>
                        <?php
                       $freelancer_image_path = dirname(__DIR__) . "/" . $freelancer["Profile_Picture"];

                        $freelancer_picture = !empty($freelancer["Profile_Picture"]) && is_file($freelancer_image_path)
                            ? "../" . $freelancer["Profile_Picture"]
                            : "../Images/default-profile.png";
                        $portfolio_url = getPortfolioUrl($freelancer["Portfolio_URL"] ?? "");
                        ?>
                        <div class="freelancer-card">
                            <div class="freelancer-heading">
                                <img src="<?php echo htmlspecialchars($freelancer_picture, ENT_QUOTES, "UTF-8"); ?>" alt="Freelancer Picture" class="freelancer-picture">
                                <div>
                                    <h3><?php echo htmlspecialchars($freelancer["Full_Name"]); ?></h3>
                                    <p><?php echo htmlspecialchars($freelancer["Location"] ?: "Location not provided"); ?></p>
                                </div>
                            </div>
                            <div class="freelancer-info"><strong>Experience:</strong> <?php echo (int)$freelancer["Experience_Years"]; ?> year(s)</div>
                            <div class="freelancer-info">
                                <strong>Client Rating:</strong>
                                <?php if ($freelancer["Total_Reviews"] > 0) { ?>
                                    <?php echo number_format($freelancer["Average_Rating"], 1); ?>/5 (<?php echo (int)$freelancer["Total_Reviews"]; ?> reviews)
                                <?php } else { ?> No reviews yet <?php } ?>
                            </div>
                            <div class="freelancer-info">
                                <strong>Skills</strong>
                                <div class="skill-list">
                                    <?php if (count($freelancer["Skills"]) > 0) { ?>
                                        <?php foreach ($freelancer["Skills"] as $skill_name) { ?>
                                            <span class="skill-tag"><?php echo htmlspecialchars($skill_name); ?></span>
                                        <?php } ?>
                                    <?php } else { ?><span>No skills added yet.</span><?php } ?>
                                </div>
                            </div>
                            <?php if ($portfolio_url !== "") { ?>
                                <button type="button" class="portfolio-link" onclick="openPortfolio(<?php echo htmlspecialchars(json_encode($portfolio_url), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($freelancer["Full_Name"]), ENT_QUOTES, "UTF-8"); ?>)">View Portfolio</button>
                            <?php } else { ?><p class="freelancer-info">No portfolio available.</p><?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="empty-message"><h3>No Freelancers Found</h3><p>Try changing your search or selecting a different skill.</p></div>
            <?php } ?>
        </div>
    </div>

    <div class="portfolio-modal" id="portfolioModal">
        <div class="portfolio-modal-content">
            <div class="portfolio-modal-header">
                <h3 id="portfolioTitle">Freelancer Portfolio</h3>
                <button type="button" class="portfolio-close" onclick="closePortfolio()">Close</button>
            </div>
            <iframe id="portfolioFrame" class="portfolio-frame" src="about:blank" title="Freelancer Portfolio" referrerpolicy="no-referrer"></iframe>
            <div class="portfolio-message" id="portfolioMessage">
                <p>This website does not allow its content to be displayed inside AI TASKSPACE.</p>
                <p>You can still view the portfolio using the link below.</p>
                <a id="portfolioFallbackLink" href="#" target="_blank" rel="noopener noreferrer">Open Portfolio in New Tab</a>
            </div>
        </div>
    </div>

    <script>
        function openPortfolio(url, freelancerName) {
            const modal = document.getElementById("portfolioModal");
            const frame = document.getElementById("portfolioFrame");
            document.getElementById("portfolioTitle").textContent = freelancerName + "'s Portfolio";
            document.getElementById("portfolioMessage").style.display = "none";
            frame.style.display = "block";
            document.getElementById("portfolioFallbackLink").href = url;
            frame.src = url;
            modal.classList.add("active");
            document.body.classList.add("modal-open");
        }
        function closePortfolio() {
            const modal = document.getElementById("portfolioModal");
            document.getElementById("portfolioFrame").src = "about:blank";
            modal.classList.remove("active");
            document.body.classList.remove("modal-open");
        }
        document.getElementById("portfolioModal").addEventListener("click", function(event) { if (event.target === this) closePortfolio(); });
        document.addEventListener("keydown", function(event) { if (event.key === "Escape") closePortfolio(); });
        document.getElementById("portfolioFrame").addEventListener("error", function() { this.style.display = "none"; document.getElementById("portfolioMessage").style.display = "block"; });
    </script>
</body>
</html>