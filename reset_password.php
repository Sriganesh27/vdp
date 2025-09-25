<?php
session_start();
require 'db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db();

    $otp = $_POST['otp'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // 1. Check if passwords match
    if ($new_password !== $confirm_password) {
        $message = "Error: New password and confirm password do not match.";
    // 2. Check if the session is valid
    } elseif (!isset($_SESSION['otp'], $_SESSION['user_id_for_reset'], $_SESSION['user_table_for_reset'])) {
        $message = "Error: Invalid or expired request. Please try again from the Forgot Password page.";
    // 3. Verify the OTP
    } elseif ($otp != $_SESSION['otp']) {
        $message = "Error: The OTP you entered is incorrect.";
    } else {
        // 4. All checks passed, proceed to update the password
        $user_id = $_SESSION['user_id_for_reset'];
        $table_name = $_SESSION['user_table_for_reset'];
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Security check to ensure the table name is one of the expected tables
        if (!in_array($table_name, ['students', 'teachers', 'admins'])) {
            $message = "Error: Invalid user type detected.";
        } else {
            // Build and execute the final update query
            $sql = "UPDATE `$table_name` SET password = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $hashed_password, $user_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $message = "Success! Your password has been reset. You can now log in with your new password.";
                // Clear the session variables after successful reset
                unset($_SESSION['otp'], $_SESSION['user_id_for_reset'], $_SESSION['user_table_for_reset']);
            } else {
                $message = "Error: Failed to reset password. The new password might be the same as the old one, or a database error occurred.";
            }
        }
    }
    $conn->close();
} else {
    // Redirect if accessed directly
    header("Location: forgot_password.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Result</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <h2>Password Reset Status</h2>
        <p><?php echo htmlspecialchars($message); ?></p>
        <div class="links">
            <a href="index.php" class="login-button">Go to Login</a>
        </div>
    </div>
</body>
</html>

