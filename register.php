
<?php
session_start();

require_once __DIR__ . "/db.php";

$errors = [];
$success = "";

$role = $_POST["role"] ?? "";

// Get previously entered values
function old($key) {
    return htmlspecialchars($_POST[$key] ?? "", ENT_QUOTES, "UTF-8");
}

// Available client types
$types = [
    "Company",
    "Startup",
    "Individual",
    "Educational Institution",
    "Non-Profit"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Common registration details
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");

    // Validate role
    if (!in_array($role, ["Client", "Freelancer"], true)) {
        $errors[] = "Please select Client or Freelancer.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (strlen($password) < 6 || strlen($password) > 50) {
        $errors[] = "Password must be between 6 and 50 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Validate phone
    if ($phone !== "" && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
        $errors[] = "Please enter a valid phone number (7-15 characters).";
    }

    // Freelancer registration
    if ($role === "Freelancer") {

        $name = trim($_POST["full_name"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $experience = $_POST["experience"] ?? "0";
        $portfolio = trim($_POST["portfolio"] ?? "");

        if ($name === "" || strlen($name) > 100) {
            $errors[] = "Please enter a valid full name (maximum 100 characters).";
        }

        if (!ctype_digit((string)$experience) ||
            (int)$experience > 60) {
            $errors[] = "Experience must be between 0 and 60 years.";
        }

        $experience = (int)$experience;

        if (strlen($location) > 100) {
            $errors[] = "Location must be 100 characters or fewer.";
        }

        if ($portfolio !== "" && !filter_var($portfolio, FILTER_VALIDATE_URL)) {
            $errors[] = "Please enter a valid portfolio URL.";
        }

        if (strlen($portfolio) > 255) {
            $errors[] = "Portfolio URL is too long.";
        }
    }

    // Client registration
    if ($role === "Client") {

        $organization = trim($_POST["organization"] ?? "");
        $client_name = trim($_POST["client_name"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $client_type = $_POST["client_type"] ?? "";

        if ($organization === "" || strlen($organization) > 150) {
            $errors[] = "Please enter a valid organization name.";
        }

        if ($client_name === "" || strlen($client_name) > 100) {
            $errors[] = "Please enter a valid contact person name.";
        }

        if (strlen($address) > 100) {
            $errors[] = "Address must be 100 characters or fewer.";
        }

        if ($client_type !== "" && !in_array($client_type, $types, true)) {
            $errors[] = "Please select a valid client type.";
        }
    }

    // Check whether email already exists
    if (empty($errors)) {

        if ($role === "Client") {
            $sql = "SELECT COUNT(*) FROM Client WHERE Email = ?";
        } else {
            $sql = "SELECT COUNT(*) FROM Freelancer WHERE Email = ?";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);

        if ($stmt->fetchColumn() > 0) {
            $errors[] = "An account with this email already exists. Please log in.";
        }
    }

    // Register user
    if (empty($errors)) {

        try {

            if ($role === "Freelancer") {

                // Generate next Freelancer ID
                $stmt = $conn->query(
                    "SELECT ISNULL(MAX(Freelancer_ID), 0) + 1
                     FROM Freelancer"
                );

                $id = $stmt->fetchColumn();

                // Insert Freelancer details
                $sql = "INSERT INTO Freelancer
                        (Freelancer_ID, Full_Name, Email, Password,
                         Phone, Location, Experience_Years, Portfolio_URL)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $id,
                    $name,
                    $email,
                    $password,
                    $phone ?: null,
                    $location ?: null,
                    $experience,
                    $portfolio ?: null
                ]);

            } else {

                // Generate next Client ID
                $stmt = $conn->query(
                    "SELECT ISNULL(MAX(Client_ID), 0) + 1
                     FROM Client"
                );

                $id = $stmt->fetchColumn();

                // Insert Client details
                $sql = "INSERT INTO Client
                        (Client_ID, Organization_Name, Password,
                         Client_Name, Email, Phone, Address, Client_Type)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $id,
                    $organization,
                    $password,
                    $client_name,
                    $email,
                    $phone ?: null,
                    $address ?: null,
                    $client_type ?: null
                ]);
            }

            // Redirect after successful registration
            header("Location: login.php?registered=1");
            exit();

        } catch (PDOException $e) {

            $errors[] = "Registration failed. Please check your information and try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Sign Up | AI TASKSPACE</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f4;
    color: #1c2b24;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 40px 16px;
}

.box {
    background: white;
    width: 100%;
    max-width: 480px;
    border-radius: 10px;
    padding: 32px 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,.08);
}

.logo {
    text-align: center;
    font-size: 22px;
    font-weight: bold;
    color: #1c2b24;
}

.logo span {
    color: #34c76a;
}

h1 {
    text-align: center;
    font-size: 22px;
    margin: 14px 0 4px;
}

.sub {
    text-align: center;
    color: #6b7a72;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin: 12px 0 5px;
}

input, select, textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #d5ddd7;
    border-radius: 5px;
    font: inherit;
    font-size: 14px;
    background: #f1f5ff;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #34c76a;
    background: white;
}

textarea {
    resize: vertical;
    min-height: 60px;
}

.two {
    display: flex;
    gap: 12px;
}

.two > div {
    flex: 1;
    min-width: 0;
}

.btn {
    width: 100%;
    margin-top: 20px;
    background: #34c76a;
    color: white;
    border: none;
    padding: 11px;
    border-radius: 6px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.btn:hover {
    background: #2bb15d;
}

.err {
    background: #fde8e8;
    color: #a32727;
    border: 1px solid #f5c2c2;
    border-radius: 6px;
    padding: 10px 14px;
    font-size: 13px;
    margin-bottom: 15px;
}

.err li {
    margin-left: 16px;
    margin-bottom: 4px;
}

.foot {
    text-align: center;
    font-size: 13px;
    margin-top: 16px;
    color: #6b7a72;
}

.foot a {
    color: #2e9e57;
    font-weight: 600;
    text-decoration: none;
}

.hide {
    display: none;
}

.hint {
    font-size: 11px;
    color: #6b7a72;
    margin-top: 3px;
}

</style>

</head>

<body>

<div class="box">

    <div class="logo">AI <span>TASKSPACE</span></div>

    <h1>Create Your Account</h1>

    <p class="sub">
        Join as a client to post projects, or as a freelancer to find work.
    </p>

    <!-- Display validation errors -->

    <?php if (!empty($errors)): ?>

        <div class="err">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php endif; ?>


    <form method="POST" action="register.php">

        <!-- Select role -->

        <label>Register As *</label>

        <select name="role" id="role" required>

            <option value="">Select your role</option>

            <option value="Client"
                <?php echo $role === "Client" ? "selected" : ""; ?>>
                Client
            </option>

            <option value="Freelancer"
                <?php echo $role === "Freelancer" ? "selected" : ""; ?>>
                Freelancer
            </option>

        </select>


        <!-- Client fields -->

        <div id="clientFields" class="hide">

            <label>Organization Name *</label>

            <input type="text"
                   name="organization"
                   maxlength="150"
                   value="<?php echo old("organization"); ?>">

            <label>Contact Person/Client Name *</label>

            <input type="text"
                   name="client_name"
                   maxlength="100"
                   value="<?php echo old("client_name"); ?>">

            <label>Client Type</label>

            <select name="client_type">

                <option value="">Select type</option>

                <?php foreach ($types as $type): ?>

                    <option value="<?php echo htmlspecialchars($type); ?>"
                        <?php echo (($_POST["client_type"] ?? "") === $type) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($type); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Address</label>

            <textarea name="address"
                      maxlength="100"><?php echo old("address"); ?></textarea>

        </div>


        <!-- Freelancer fields -->

        <div id="freelancerFields" class="hide">

            <label>Full Name *</label>

            <input type="text"
                   name="full_name"
                   maxlength="100"
                   value="<?php echo old("full_name"); ?>">

            <div class="two">

                <div>

                    <label>Location</label>

                    <input type="text"
                           name="location"
                           maxlength="100"
                           value="<?php echo old("location"); ?>">

                </div>

                <div>

                    <label>Years of Experience</label>

                    <input type="number"
                           name="experience"
                           min="0"
                           max="60"
                           value="<?php echo old("experience") ?: "0"; ?>">

                </div>

            </div>

            <label>Portfolio URL</label>

            <input type="url"
                   name="portfolio"
                   maxlength="255"
                   placeholder="https://"
                   value="<?php echo old("portfolio"); ?>">

        </div>


        <!-- Common fields -->

        <div id="commonFields" class="hide">

            <label>Email Address *</label>

            <input type="email"
                   name="email"
                   maxlength="100"
                   value="<?php echo old("email"); ?>"
                   required>

            <label>Phone Number</label>

            <input type="text"
                   name="phone"
                   maxlength="15"
                   value="<?php echo old("phone"); ?>">

            <div class="two">

                <div>

                    <label>Password *</label>

                    <input type="password"
                           name="password"
                           minlength="6"
                           maxlength="50"
                           required>

                </div>

                <div>

                    <label>Confirm Password *</label>

                    <input type="password"
                           name="confirm_password"
                           minlength="6"
                           maxlength="50"
                           required>

                </div>

            </div>

            <p class="hint">Password must contain 6 to 50 characters.</p>

            <button type="submit" class="btn">
                Create Account
            </button>

        </div>

    </form>


    <div class="foot">
        Already have an account?
        <a href="login.php">Log In</a>
    </div>

    <div class="foot" style="margin-top:8px">
        <a href="index.php">&larr; Back to Home</a>
    </div>

</div>


<script>

// Show fields according to selected role

const roleSelect = document.getElementById("role");

function toggleFields() {

    const role = roleSelect.value;

    function showFields(id, show) {

        const section = document.getElementById(id);

        section.classList.toggle("hide", !show);

        section.querySelectorAll("input, select, textarea").forEach(field => {
            field.disabled = !show;
        });
    }

    showFields("clientFields", role === "Client");

    showFields("freelancerFields", role === "Freelancer");

    showFields("commonFields", role !== "");

}

roleSelect.addEventListener("change", toggleFields);

toggleFields();

</script>

</body>
</html>
