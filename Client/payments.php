<?php

require_once __DIR__ . "/includes/auth.php";

$sql = "SELECT Client_Name, Organization_Name, Profile_Picture FROM Client WHERE Client_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (empty($_SESSION["csrf_token"])) { $_SESSION["csrf_token"] = bin2hex(random_bytes(32)); }

$message = $_SESSION["payment_message"] ?? "";
$message_type = $_SESSION["payment_message_type"] ?? "success";
unset($_SESSION["payment_message"]); unset($_SESSION["payment_message_type"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm_payment"])) {
    $payment_id = filter_input(INPUT_POST, "payment_id", FILTER_VALIDATE_INT);
    $payment_method = trim($_POST["payment_method"] ?? "");
    $transaction_reference = trim($_POST["transaction_reference"] ?? "");
    $csrf_token = $_POST["csrf_token"] ?? "";
    $allowed_methods = ["Bank Transfer", "Cash", "Other"];

    if (!$payment_id) {
        $_SESSION["payment_message"] = "Invalid payment selected."; $_SESSION["payment_message_type"] = "error";
    } elseif (!hash_equals($_SESSION["csrf_token"], $csrf_token)) {
        $_SESSION["payment_message"] = "Invalid request. Please try again."; $_SESSION["payment_message_type"] = "error";
    } elseif (!in_array($payment_method, $allowed_methods, true)) {
        $_SESSION["payment_message"] = "Please select a valid payment method."; $_SESSION["payment_message_type"] = "error";
    } elseif (strlen($transaction_reference) > 100) {
        $_SESSION["payment_message"] = "Transaction reference cannot exceed 100 characters."; $_SESSION["payment_message_type"] = "error";
    } else {
        try {//sp_Client_ConfirmPayment
            $stmt = $conn->prepare("EXEC sp_Client_ConfirmPayment @PaymentID = ?, @ClientID = ?, @PaymentMethod = ?, @TransactionReference = ?");
            $stmt->execute([$payment_id, $client_id, $payment_method, $transaction_reference ?: null]);
            $_SESSION["payment_message"] = "Payment successfully marked as completed."; $_SESSION["payment_message_type"] = "success";
        } catch (PDOException $e) {
            $_SESSION["payment_message"] = $e->getMessage(); $_SESSION["payment_message_type"] = "error";
        }
    }
    header("Location: payments.php"); exit();
}


// vw_ClientPaymentHistory
$stmt = $conn->prepare("SELECT * FROM vw_ClientPaymentHistory WHERE Client_ID = ? ORDER BY Payment_Date DESC, Payment_ID DESC");

$stmt->execute([$client_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_paid = 0; $total_pending = 0; $completed_count = 0; $pending_count = 0;
foreach ($payments as $payment) {
    if ($payment["Payment_Status"] === "Completed") { $total_paid += (float) $payment["Amount"]; $completed_count++; }
    if ($payment["Payment_Status"] === "Pending") { $total_pending += (float) $payment["Amount"]; $pending_count++; }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">AI <span>TASKSPACE</span></div>
        <a href="dashboard.php">Dashboard</a>
        <a href="find-freelancers.php">Find Freelancers</a>
        <a href="profile.php">My Profile</a>
        <a href="post-project.php">Post a Project</a>
        <a href="my-projects.php">My Projects</a>
        <a href="project-requirements.php">Project Requirements</a>
        <a href="proposals.php">Proposals</a>
        <a href="payments.php" class="active">Payments</a>
        <a href="reviews.php">Reviews</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main">
        <div class="topbar">
            <div><h2>Payments</h2><p>Manage and confirm your project payments.</p></div>
            <div class="profile">
                <?php if (!empty($client["Profile_Picture"])): ?>
                    <img src="../<?php echo htmlspecialchars($client["Profile_Picture"]); ?>" alt="Profile Picture" class="profile-picture">
                <?php endif; ?>
                <div class="profile-details">
                    <strong><?php echo htmlspecialchars($client["Client_Name"] ?? "Client"); ?></strong>
                    <p>Client Account</p>
                </div>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_type === 'error' ? 'error' : 'success'; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="payment-summary">
            <div class="card"><p>Total Payments</p><h2><?php echo count($payments); ?></h2></div>
            <div class="card"><p>Completed Payments</p><h2>Rs. <?php echo number_format($total_paid, 2); ?></h2></div>
            <div class="card"><p>Pending Payments</p><h2>Rs. <?php echo number_format($total_pending, 2); ?></h2></div>
        </div>

        <div class="section">
            <h3>Payment History</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Project</th><th>Freelancer</th><th>Amount</th><th>Payment Date</th><th>Method</th><th>Reference</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (count($payments) > 0): ?>
                            <?php foreach ($payments as $payment): ?>
                                <?php $status_class = strtolower(str_replace(" ", "-", $payment["Payment_Status"])); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment["Project_Title"]); ?></td>
                                    <td><?php echo htmlspecialchars($payment["Full_Name"]); ?></td>
                                    <td class="amount">Rs. <?php echo number_format((float) $payment["Amount"], 2); ?></td>
                                    <td><?php echo !empty($payment["Payment_Date"]) ? date("Y-m-d", strtotime($payment["Payment_Date"])) : "Not available"; ?></td>
                                    <td><?php echo htmlspecialchars($payment["Payment_Method"] ?? "Not specified"); ?></td>
                                    <td><span class="reference"><?php echo htmlspecialchars($payment["Transaction_Reference"] ?? "N/A"); ?></span></td>
                                    <td><span class="status <?php echo htmlspecialchars($status_class); ?>"><?php echo htmlspecialchars($payment["Payment_Status"]); ?></span></td>
                                    <td class="payment-action">
                                        <?php if ($payment["Payment_Status"] === "Pending"): ?>
                                            <details>
                                                <summary class="review-btn">Pay Now</summary>
                                                <form method="POST" class="payment-form">
                                                    <input type="hidden" name="payment_id" value="<?php echo (int) $payment["Payment_ID"]; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                                                    <label>Payment Method</label>
                                                    <select name="payment_method" required>
                                                        <option value="">Select Method</option>
                                                        <option value="Bank Transfer">Bank Transfer</option>
                                                        <option value="Cash">Cash</option>
                                                        <option value="Other">Other</option>
                                                    </select>
                                                    <label>Transaction Reference (Optional)</label>
                                                    <input type="text" name="transaction_reference" maxlength="100" placeholder="Enter reference number">
                                                    <button type="submit" name="confirm_payment" value="1" onclick="return confirm('Have you already made this payment? Confirming will mark it as completed.');">Confirm Payment</button>
                                                    <p class="payment-note">Only confirm after you have actually made the payment.</p>
                                                </form>
                                            </details>
                                        <?php elseif ($payment["Payment_Status"] === "Completed"): ?>
                                            <span class="no-action">Payment Completed</span>
                                        <?php else: ?>
                                            <span class="no-action">No Action Available</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="empty-message">No payment records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>