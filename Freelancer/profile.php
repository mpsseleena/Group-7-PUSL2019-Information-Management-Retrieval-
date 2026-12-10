
<?php
require_once 'includes/auth.php';

$flash = null;
$newImagePath = null;
$newImageFullPath = null;

// Get current freelancer details
$stmt = $conn->prepare("
    SELECT Full_Name, Email, Phone, Location,
           Experience_Years, Portfolio_URL,
           Registration_Date, Profile_Picture
    FROM Freelancer
    WHERE Freelancer_ID = ?
");
$stmt->execute([$freelancerId]);
$f = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$f) {
    die('Freelancer profile not found.');
}

// Update profile when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $experience = filter_var($_POST['experience'] ?? 0, FILTER_VALIDATE_INT);
    $portfolio = trim($_POST['portfolio'] ?? '');

    if ($name === '' || strlen($name) > 100) {
        $flash = ['error', 'Enter a valid name (maximum 100 characters).'];

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $flash = ['error', 'Enter a valid email address.'];

    } elseif (strlen($phone) > 15) {
        $flash = ['error', 'Phone number must not exceed 15 characters.'];

    } elseif ($experience === false || $experience < 0) {
        $flash = ['error', 'Enter a valid number of experience years.'];

    } elseif (strlen($location) > 100) {
        $flash = ['error', 'Location must not exceed 100 characters.'];

    } elseif (strlen($portfolio) > 255 ||
        ($portfolio !== '' && !filter_var($portfolio, FILTER_VALIDATE_URL))) {
        $flash = ['error', 'Enter a valid portfolio URL.'];

    } else {

        // Validate uploaded profile picture
        $upload = $_FILES['profile_picture'] ?? null;

        if ($upload !== null && $upload['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $flash = ['error', 'There was an error uploading your profile picture.'];

            } elseif ($upload['size'] > 2 * 1024 * 1024) {
                $flash = ['error', 'Profile picture must be smaller than 2 MB.'];

            } else {

                // Check actual file type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $upload['tmp_name']);
                finfo_close($finfo);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mime])) {
                    $flash = ['error', 'Only JPG, PNG and WEBP images are allowed.'];

                } else {

                    $extension = $allowedTypes[$mime];

                    // Create upload folder
                    $uploadDirectory = __DIR__ . '/uploads/profile_pictures/';

                    if (!is_dir($uploadDirectory)) {
                        if (!mkdir($uploadDirectory, 0755, true)) {
                            $flash = ['error', 'Unable to create the profile picture folder.'];
                        }
                    }

                    if ($flash === null) {

                        // Generate unique filename
                        $fileName = 'freelancer_' . $freelancerId . '_' .
                                    bin2hex(random_bytes(8)) . '.' . $extension;

                        $newImageFullPath = $uploadDirectory . $fileName;

                        // Save path relative to main IMR folder
                        $newImagePath = 'Freelancer/uploads/profile_pictures/' . $fileName;

                        if (!move_uploaded_file($upload['tmp_name'], $newImageFullPath)) {
                            $flash = ['error', 'Unable to save the uploaded profile picture.'];
                            $newImagePath = null;
                            $newImageFullPath = null;
                        }
                    }
                }
            }
        }

        // Update database
        if ($flash === null) {

            try {

                $oldImagePath = $f['Profile_Picture'];

                // Keep existing picture if no new picture was uploaded
                $profilePicture = $newImagePath ?? $oldImagePath;

                $stmt = $conn->prepare("
                    UPDATE Freelancer
                    SET Full_Name = ?,
                        Email = ?,
                        Phone = ?,
                        Location = ?,
                        Experience_Years = ?,
                        Portfolio_URL = ?,
                        Profile_Picture = ?
                    WHERE Freelancer_ID = ?
                ");

                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    $location,
                    $experience,
                    $portfolio,
                    $profilePicture,
                    $freelancerId
                ]);

                // Delete old uploaded picture after successful update
                if (
                    $newImagePath !== null &&
                    !empty($oldImagePath) &&
                    strpos($oldImagePath, 'Freelancer/uploads/profile_pictures/') === 0
                ) {
                    $oldFullPath = dirname(__DIR__) . '/' . $oldImagePath;

                    if (is_file($oldFullPath)) {
                        unlink($oldFullPath);
                    }
                }

                $flash = ['success', 'Profile updated successfully.'];

            } catch (PDOException $e) {

                // Delete newly uploaded picture if database update fails
                if ($newImageFullPath !== null && is_file($newImageFullPath)) {
                    unlink($newImageFullPath);
                }

                if ($e->getCode() === '23000' || $e->getCode() === '23505') {
                    $flash = ['error', 'That email address is already used by another account.'];
                } else {
                    $flash = ['error', 'Could not update your profile. Please try again.'];
                }
            }
        }
    }

    // Reload freelancer details
    $stmt = $conn->prepare("
        SELECT Full_Name, Email, Phone, Location,
               Experience_Years, Portfolio_URL,
               Registration_Date, Profile_Picture
        FROM Freelancer
        WHERE Freelancer_ID = ?
    ");

    $stmt->execute([$freelancerId]);
    $f = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Current profile picture
$freelancer_image_path = dirname(__DIR__) . '/' . ($f['Profile_Picture'] ?? '');

$profilePicture = !empty($f['Profile_Picture']) &&
                  is_file($freelancer_image_path)
    ? '../' . $f['Profile_Picture']
    : '../Images/default-profile.png';

$pageTitle = 'My Profile';
$pageSubtitle = 'View and manage your personal information.';
$active = 'profile';

include 'includes/header.php';
?>

<div class="card">

    <h2>Freelancer Details</h2>

    <?php if ($flash !== null) { ?>
        <div class="<?php echo $flash[0] === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php } ?>

    <form method="post" enctype="multipart/form-data">

        <!-- Profile Picture -->
        <div class="picture-section">

            <img
                src="<?php echo htmlspecialchars($profilePicture, ENT_QUOTES, 'UTF-8'); ?>"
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

        <div class="form-row">

            <div class="form-group">
                <label>Full Name *</label>
                <input
                    type="text"
                    name="full_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($f['Full_Name'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email Address *</label>
                <input
                    type="email"
                    name="email"
                    maxlength="100"
                    value="<?= htmlspecialchars($f['Email'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Phone Number</label>
                <input
                    type="text"
                    name="phone"
                    maxlength="15"
                    value="<?= htmlspecialchars($f['Phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label>Location</label>
                <input
                    type="text"
                    name="location"
                    maxlength="100"
                    value="<?= htmlspecialchars($f['Location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Years of Experience</label>
                <input
                    type="number"
                    min="0"
                    name="experience"
                    value="<?= (int)$f['Experience_Years'] ?>"
                >
            </div>

            <div class="form-group">
                <label>Portfolio URL</label>
                <input
                    type="url"
                    name="portfolio"
                    maxlength="255"
                    value="<?= htmlspecialchars($f['Portfolio_URL'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="https://"
                >
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Registration Date</label>
                <input
                    type="text"
                    value="<?= htmlspecialchars($f['Registration_Date'], ENT_QUOTES, 'UTF-8') ?>"
                    readonly
                >
            </div>

            <div class="form-group"></div>

        </div>

        <button class="btn" type="submit">Save Changes</button>

    </form>

</div>

<?php include 'includes/footer.php'; ?>
