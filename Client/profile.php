<?php

require_once __DIR__ . "/includes/auth.php";

$client_id = $_SESSION["client_id"];

$success = "";
$error = "";

// Get client details
$sql = "SELECT Organization_Name, Client_Name, Email, Phone,
               Address, Client_Type, Registration_Date, Profile_Picture
        FROM Client
        WHERE Client_ID = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    die("Client profile not found.");
}


// Update profile when form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $organization_name = trim($_POST["organization_name"] ?? "");
    $client_name = trim($_POST["client_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $client_type = trim($_POST["client_type"] ?? "");

    $newImagePath = null;
    $newImageFullPath = null;

    // Validate required fields
    if ($organization_name === "" || $client_name === "" || $email === "") {

        $error = "Please fill in all required fields.";

    } elseif (strlen($organization_name) > 150 ||
              strlen($client_name) > 100 ||
              strlen($email) > 100) {

        $error = "One or more fields exceed the allowed length.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($phone) > 15 ||
              ($phone !== "" && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone))) {

        $error = "Please enter a valid phone number.";

    } elseif (strlen($address) > 100) {

        $error = "Address must be 100 characters or fewer.";

    } elseif ($client_type !== "" &&
              !in_array($client_type, [
                  "Company",
                  "Startup",
                  "Individual",
                  "Educational Institution",
                  "Non-Profit"
              ], true)) {

        $error = "Please select a valid client type.";

    } else {

        // Validate uploaded profile picture
        $upload = $_FILES["profile_picture"] ?? null;

        if ($upload !== null && $upload["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($upload["error"] !== UPLOAD_ERR_OK) {

                $error = "There was an error uploading your profile picture.";

            } elseif ($upload["size"] > 2 * 1024 * 1024) {

                $error = "Profile picture must be smaller than 2 MB.";

            } else {

                // Check actual file type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $upload["tmp_name"]);
                finfo_close($finfo);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowedTypes[$mime])) {

                    $error = "Only JPG, PNG and WEBP images are allowed.";

                } else {

                    $extension = $allowedTypes[$mime];

                    // Create upload folder
                    $uploadDirectory = __DIR__ . "/uploads/profile_pictures/";

                    if (!is_dir($uploadDirectory)) {

                        if (!mkdir($uploadDirectory, 0755, true)) {
                            $error = "Unable to create the profile picture folder.";
                        }
                    }

                    if ($error === "") {

                        // Generate filename
                        $fileName = "client_" . $client_id . "_" .
                                    bin2hex(random_bytes(8)) . "." . $extension;

                        $newImageFullPath = $uploadDirectory . $fileName;

                        $newImagePath = "uploads/profile_pictures/" . $fileName;

                        if (!move_uploaded_file($upload["tmp_name"], $newImageFullPath)) {

                            $error = "Unable to save the uploaded profile picture.";
                        }
                    }
                }
            }
        }

        // Update database
        if ($error === "") {

            try {

                $oldImagePath = $client["Profile_Picture"];

                // Keep existing picture if no new picture was uploaded
                $profilePicture = $newImagePath ?? $oldImagePath;

                $sql = "UPDATE Client
                        SET Organization_Name = ?,
                            Client_Name = ?,
                            Email = ?,
                            Phone = ?,
                            Address = ?,
                            Client_Type = ?,
                            Profile_Picture = ?
                        WHERE Client_ID = ?";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $organization_name,
                    $client_name,
                    $email,
                    $phone ?: null,
                    $address ?: null,
                    $client_type ?: null,
                    $profilePicture,
                    $client_id
                ]);

                if ($newImagePath !== null &&
                    !empty($oldImagePath) &&
                    strpos($oldImagePath, "uploads/profile_pictures/") === 0) {

                    $oldFullPath = __DIR__ . "/" . $oldImagePath;

                    if (is_file($oldFullPath)) {
                        unlink($oldFullPath);
                    }
                }

                $success = "Profile updated successfully!";

            } catch (PDOException $e) {

                if ($newImageFullPath !== null && is_file($newImageFullPath)) {
                    unlink($newImageFullPath);
                }

                if ($e->getCode() == "23000") {
                    $error = "This email address is already registered.";
                } else {
                    $error = "Unable to update profile. Please try again.";
                }
            }
        }
    }

    // Reload client details
    $stmt = $conn->prepare($sql = "SELECT Organization_Name, Client_Name, Email,
                                          Phone, Address, Client_Type,
                                          Registration_Date, Profile_Picture
                                   FROM Client
                                   WHERE Client_ID = ?");

    $stmt->execute([$client_id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
}


// Current profile picture
$client_image_path = dirname(__DIR__) . "/" . $client["Profile_Picture"];

$profile_picture = !empty($client["Profile_Picture"]) &&
                   is_file($client_image_path)
    ? "../" . $client["Profile_Picture"]
    : "../Images/default-profile.png";

?>

<!DOCTYPE html>
<html>

<head>

    <title>My Profile | AI TASKSPACE</title>

    <link rel="stylesheet" href="assets/client.css">


</head>

<body>

    <!-- Sidebar -->

    <div class="sidebar">

        <div class="logo">AI <span>TASKSPACE</span></div>

        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php" class="active">My Profile</a>
        <a href="post-project.php">Post a Project</a>
        <a href="my-projects.php">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>

    </div>


    <!-- Main Content -->

    <div class="main">

        <div class="topbar">

            <h1>My Profile</h1>

            <p>View and manage your organization information.</p>

        </div>


        <div class="section">

            <h3>Organization Details</h3>

            <?php if ($success !== "") { ?>

                <div class="success">
                    <?php echo htmlspecialchars($success); ?>
                </div>

            <?php } ?>

            <?php if ($error !== "") { ?>

                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php } ?>

            <form method="POST" action="profile.php" enctype="multipart/form-data">

                <!-- Profile picture -->

                <div class="picture-section">

                    <img
                        src="<?php echo htmlspecialchars($profile_picture); ?>"
                        alt="Profile Picture"
                        class="profile-picture"
                    >

                    <div class="picture-info">

                        <strong>Profile Picture</strong>

                        <p>Upload a JPG, PNG or WEBP image. Maximum size: 2 MB.</p>

                        <input
                            type="file"
                            name="profile_picture"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group">

                        <label>Organization Name *</label>

                        <input
                            type="text"
                            name="organization_name"
                            value="<?php echo htmlspecialchars($client["Organization_Name"] ?? ""); ?>"
                            maxlength="150"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Client Name/Contact Person *</label>

                        <input
                            type="text"
                            name="client_name"
                            value="<?php echo htmlspecialchars($client["Client_Name"] ?? ""); ?>"
                            maxlength="100"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Email Address *</label>

                        <input
                            type="email"
                            name="email"
                            value="<?php echo htmlspecialchars($client["Email"] ?? ""); ?>"
                            maxlength="100"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Phone Number</label>

                        <input
                            type="text"
                            name="phone"
                            value="<?php echo htmlspecialchars($client["Phone"] ?? ""); ?>"
                            maxlength="15"
                        >

                    </div>


                    <div class="form-group full">

                        <label>Address</label>

                        <textarea name="address" maxlength="100"><?php echo htmlspecialchars($client["Address"] ?? ""); ?></textarea>

                    </div>


                    <div class="form-group">

                        <label>Client Type</label>

                        <select name="client_type">

                            <option value="">Select Client Type</option>

                            <?php
                            $clientTypes = [
                                "Company",
                                "Startup",
                                "Individual",
                                "Educational Institution",
                                "Non-Profit"
                            ];

                            foreach ($clientTypes as $type) {
                            ?>

                                <option value="<?php echo htmlspecialchars($type); ?>"
                                    <?php echo (($client["Client_Type"] ?? "") === $type) ? "selected" : ""; ?>>

                                    <?php echo htmlspecialchars($type); ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>Registration Date</label>

                        <input
                            type="text"
                            class="date-field"
                            value="<?php echo htmlspecialchars($client["Registration_Date"] ?? ""); ?>"
                            readonly
                        >

                    </div>

                </div>


                <button type="submit" class="btn">
                    Save Changes
                </button>

            </form>

        </div>

    </div>

</body>

</html>
