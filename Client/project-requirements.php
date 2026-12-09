<?php

require_once 'includes/auth.php';

$message = "";
$message_type = "success";

$levels = ["Beginner", "Intermediate", "Advanced", "Expert"];


// Get all projects by this client 

$stmt = $conn->prepare(
    "SELECT Project_ID, Project_Title, Project_Status
     FROM Project
     WHERE Client_ID = ?
     ORDER BY Created_Date DESC, Project_ID DESC"
);
$stmt->execute([$client_id]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get the selected project

$project_id = (int)($_GET["project_id"] ?? $_POST["project_id"] ?? 0);
$project = null;

if ($project_id > 0) {
    foreach ($projects as $p) {
        if ((int)$p["Project_ID"] === $project_id) {
            $project = $p;
            break;
        }
    }
}

$can_edit = $project && $project["Project_Status"] === "Open";



if ($project && $_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$can_edit) {

        $message = "Requirements can only be changed while the project is Open.";
        $message_type = "error";

    } elseif (isset($_POST["add"])) {

        $skill_id = (int)($_POST["skill_id"] ?? 0);
        $level = trim($_POST["required_level"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($skill_id <= 0) {

            $message = "Please select a skill.";
            $message_type = "error";

        } elseif ($level !== "" && !in_array($level, $levels, true)) {

            $message = "Please select a valid required level.";
            $message_type = "error";

        } elseif (strlen($description) > 100) {

            $message = "Description must be 100 characters or fewer.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare("SELECT COUNT(*) FROM AI_Skill WHERE Skill_ID = ?");
            $stmt->execute([$skill_id]);

            if ((int)$stmt->fetchColumn() === 0) {

                $message = "The selected skill does not exist.";
                $message_type = "error";

            } else {

                $stmt = $conn->prepare(
                    "SELECT COUNT(*) FROM Project_Requirement
                     WHERE Project_ID = ? AND Skill_ID = ?"
                );
                $stmt->execute([$project_id, $skill_id]);

                if ((int)$stmt->fetchColumn() > 0) {

                    $message = "This skill is already listed as a requirement for this project.";
                    $message_type = "error";

                } else {

                    try {

                        $conn->beginTransaction();

                        $stmt = $conn->query(
                            "SELECT ISNULL(MAX(Requirement_ID), 0) + 1
                             FROM Project_Requirement WITH (UPDLOCK, HOLDLOCK)"
                        );
                        $requirement_id = (int)$stmt->fetchColumn();

                        $stmt = $conn->prepare(
                            "INSERT INTO Project_Requirement
                             (Requirement_ID, Project_ID, Skill_ID,
                              Requirement_Description, Required_Level)
                             VALUES (?, ?, ?, ?, ?)"
                        );

                        $stmt->execute([
                            $requirement_id,
                            $project_id,
                            $skill_id,
                            $description !== "" ? $description : null,
                            $level !== "" ? $level : null
                        ]);

                        $conn->commit();

                        $message = "Requirement added successfully.";

                    } catch (Throwable $e) {

                        if ($conn->inTransaction()) {
                            $conn->rollBack();
                        }

                        $message = "Unable to add the requirement.";
                        $message_type = "error";
                    }
                }
            }
        }

    } elseif (isset($_POST["delete"])) {

        $requirement_id = (int)$_POST["delete"];

        // Delete only if the requirement belongs to this project
        $stmt = $conn->prepare(
            "DELETE FROM Project_Requirement
             WHERE Requirement_ID = ? AND Project_ID = ?"
        );
        $stmt->execute([$requirement_id, $project_id]);

        if ($stmt->rowCount() > 0) {
            $message = "Requirement removed.";
        } else {
            $message = "Requirement not found.";
            $message_type = "error";
        }
    }
}


// Get all skills grouped by category for the dropdown

$stmt = $conn->query(
    "SELECT Skill_ID, Skill_Name, Skill_Category
     FROM AI_Skill
     ORDER BY Skill_Category, Skill_Name"
);
$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get requirements of the selected project

$requirements = [];

if ($project) {

    $stmt = $conn->prepare(
        "SELECT r.Requirement_ID, r.Requirement_Description, r.Required_Level,
                s.Skill_Name, s.Skill_Category
         FROM Project_Requirement r
         INNER JOIN AI_Skill s ON s.Skill_ID = r.Skill_ID
         WHERE r.Project_ID = ?
         ORDER BY s.Skill_Name"
    );
    $stmt->execute([$project_id]);
    $requirements = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Project Requirements | AI TASKSPACE</title>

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
        <a href="project-requirements.php" class="active">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>

    </div>


    <!-- Main Content -->

    <div class="main">

        <div class="topbar">

            <div>
                <h1>Project Requirements</h1>
                <p>Specify the AI skills freelancers need for your project.</p>
            </div>

            <a href="my-projects.php" class="post-btn">
                &larr; My Projects
            </a>

        </div>


        <?php if ($message != "") { ?>
            <div class="message <?php echo $message_type === 'error' ? 'error' : ''; ?>">
                <?php echo h($message); ?>
            </div>
        <?php } ?>


        <!-- Project selector -->

        <div class="form-section">

            <h2>Select Project</h2>

            <?php if (count($projects) === 0) { ?>

                <p>
                    You have not posted any projects yet.
                    <a class="file-link" href="post-project.php">Post a project</a>
                    first, then add its requirements here.
                </p>

            <?php } else { ?>

                <form method="GET">

                    <div class="form-group">
                        <label>Project</label>
                        <select name="project_id" onchange="this.form.submit()" required>
                            <option value="">-- Choose a project --</option>
                            <?php foreach ($projects as $p) { ?>
                                <option value="<?php echo (int)$p['Project_ID']; ?>"
                                    <?php echo $p['Project_ID'] == $project_id ? 'selected' : ''; ?>>
                                    #<?php echo (int)$p['Project_ID']; ?> -
                                    <?php echo h($p['Project_Title']); ?>
                                    (<?php echo h($p['Project_Status']); ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <noscript>
                        <button type="submit" class="submit-btn">Open</button>
                    </noscript>

                </form>

                <?php if ($project_id > 0 && !$project) { ?>
                    <div class="message error">
                        Project not found. Please choose one of your own projects.
                    </div>
                <?php } ?>

            <?php } ?>

        </div>


        <?php if ($project) { ?>

            <!-- Current requirements -->

            <div class="section">

                <h3>
                    Requirements for
                    "<?php echo h($project['Project_Title']); ?>"
                </h3>

                <div class="table-container">

                    <table>

                        <tr>
                            <th>Skill</th>
                            <th>Category</th>
                            <th>Required Level</th>
                            <th>Notes</th>
                            <?php if ($can_edit) { ?>
                                <th>Action</th>
                            <?php } ?>
                        </tr>

                        <?php if (count($requirements) > 0) { ?>

                            <?php foreach ($requirements as $r) { ?>

                                <tr>

                                    <td><strong><?php echo h($r["Skill_Name"]); ?></strong></td>

                                    <td><?php echo h($r["Skill_Category"] ?: "-"); ?></td>

                                    <td><?php echo h($r["Required_Level"] ?: "Any"); ?></td>

                                    <td class="description">
                                        <?php echo h($r["Requirement_Description"] ?: "-"); ?>
                                    </td>

                                    <?php if ($can_edit) { ?>
                                        <td>
                                            <form method="POST"
                                                  onsubmit="return confirm('Remove this requirement?');">
                                                <input type="hidden" name="project_id"
                                                       value="<?php echo $project_id; ?>">
                                                <button type="submit" name="delete"
                                                        value="<?php echo (int)$r['Requirement_ID']; ?>"
                                                        class="review-btn"
                                                        style="border:0;cursor:pointer;">
                                                    Remove
                                                </button>
                                            </form>
                                        </td>
                                    <?php } ?>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="<?php echo $can_edit ? 5 : 4; ?>" class="no-projects">
                                    No requirements have been added to this project yet.
                                </td>
                            </tr>

                        <?php } ?>

                    </table>

                </div>

            </div>


            <!-- Add requirement -->

            <?php if ($can_edit) { ?>

                <div class="form-section">

                    <h2>Add a Requirement</h2>

                    <p>Choose a skill and how experienced the freelancer should be.</p>

                    <form method="POST">

                        <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">

                        <div class="form-group">
                            <label>AI Skill *</label>
                            <select name="skill_id" required>
                                <option value="">-- Select a skill --</option>
                                <?php
                                $current_category = null;
                                foreach ($skills as $s) {
                                    $category = $s["Skill_Category"] ?: "Other";
                                    if ($category !== $current_category) {
                                        if ($current_category !== null) {
                                            echo "</optgroup>";
                                        }
                                        echo '<optgroup label="' . h($category) . '">';
                                        $current_category = $category;
                                    }
                                ?>
                                    <option value="<?php echo (int)$s['Skill_ID']; ?>">
                                        <?php echo h($s["Skill_Name"]); ?>
                                    </option>
                                <?php
                                }
                                if ($current_category !== null) {
                                    echo "</optgroup>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Required Level</label>
                            <select name="required_level">
                                <option value="">Any level</option>
                                <?php foreach ($levels as $lvl) { ?>
                                    <option value="<?php echo h($lvl); ?>"><?php echo h($lvl); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Notes (optional)</label>
                            <input type="text" name="description" maxlength="100"
                                   placeholder="e.g. Experience with transformer models">
                        </div>

                        <button type="submit" name="add" value="1" class="submit-btn">
                            Add Requirement
                        </button>

                    </form>

                </div>

            <?php } else { ?>

                <div class="message">
                    Requirements are locked because this project is
                    <?php echo h($project["Project_Status"]); ?>.
                </div>

            <?php } ?>

        <?php } ?>

    </div>

</body>

</html>