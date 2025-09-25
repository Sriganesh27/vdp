<?php
session_start();
require 'db_connect.php';

// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer files
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';


$message = '';
$is_otp_sent = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db();
    $contact_input = mysqli_real_escape_string($conn, $_POST['contact_info']);
    
    $user_found = false;
    $user_id = null;
    $user_table = null;
    $user_email = null;
    
    // Check for the contact info in all three tables
    $tables = ['students', 'teachers', 'admins'];
    foreach ($tables as $table) {
        
        // --- FIX: Use a different query for the 'admins' table ---
        if ($table === 'admins') {
            // Admins table only has an email, not a mobile number
            $sql = "SELECT user_id, email FROM `admins` WHERE email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $contact_input);
        } else {
            // Students and Teachers have both email and mobile
            $sql = "SELECT user_id, email FROM `$table` WHERE email = ? OR mobile_number = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $contact_input, $contact_input);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            $user_found = true;
            $user_id = $user_data['user_id'];
            $user_email = $user_data['email'];
            $user_table = $table;
            break;
        }
    }
    
    if ($user_found && !empty($user_email)) {
        $otp = random_int(100000, 999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['user_id_for_reset'] = $user_id;
        $_SESSION['user_table_for_reset'] = $user_table;

        // --- PHPMailer EMAIL SENDING LOGIC ---
        $mail = new PHPMailer(true);
        try {
            //Server settings for GMAIL
            // To see detailed error logs for testing, uncomment the next line
            // $mail->SMTPDebug = SMTP::DEBUG_SERVER;                     
            $mail->isSMTP();                                           
            $mail->Host       = 'smtp.gmail.com';                     
            $mail->SMTPAuth   = true;                                   
            $mail->Username   = 'sriganeshgoud9154@gmail.com'; // <<< YOUR GMAIL EMAIL
            $mail->Password   = 'ohja oozh aiat bnbb'; // <<< YOUR GMAIL APP PASSWORD
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            
            $mail->Port       = 465;                                    

            //Recipients
            $mail->setFrom('YOUR_GMAIL_ADDRESS@gmail.com', 'VDP School ERP'); // From Address
            $mail->addAddress($user_email); // To Address (the user's email)

            //Content
            $mail->isHTML(true);                                  
            $mail->Subject = 'Your Password Reset OTP';
            $mail->Body    = 'Your one-time password (OTP) for resetting your ERP password is: <b>' . $otp . '</b>';
            $mail->AltBody = 'Your one-time password (OTP) for resetting your ERP password is: ' . $otp;

            $mail->send();
            $message = 'An OTP has been sent to your registered email address. Please check your inbox.';
            $is_otp_sent = true;
        } catch (Exception $e) {
            // If email fails, show a generic error.
            // For developers, you can see the detailed error by checking the $mail->ErrorInfo
            $message = "We found your account, but could not send the OTP email. Please contact the administrator.";
            // For debugging: $message = "Mailer Error: {$mail->ErrorInfo}";
        }
        
    } else {
        $message = "We could not find a user with that contact information or registered email address.";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <?php if ($is_otp_sent): ?>
            <form action="reset_password.php" method="POST" class="login-form">
                <h2>Reset Password</h2>
                <p>Please enter the OTP sent to your registered email to verify your identity.</p>
                <div class="form-group">
                    <label for="otp">Enter OTP:</label>
                    <input type="text" id="otp" name="otp" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="login-button">Reset Password</button>
            </form>
        <?php else: ?>
            <form action="forgot_password.php" method="POST" class="login-form">
                <h2>Forgot Password?</h2>
                <p>Enter your registered Email or Mobile Number.</p>
                <div class="form-group">
                    <label for="contact_info">Email or Mobile Number:</label>
                    <input type="text" id="contact_info" name="contact_info" required>
                </div>
                <button type="submit" class="login-button">Get OTP</button>
            </form>
        <?php endif; ?>
        <?php if ($message): ?>
            <p class="error-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
    </div>
</body>
</html>

