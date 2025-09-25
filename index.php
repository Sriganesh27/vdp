<?php
session_start();
// Redirect already logged-in users to their dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] == 'Student') {
        header('Location: dashboard_student.php');
    } elseif ($_SESSION['user_type'] == 'Teacher') {
        header('Location: dashboard_teacher.php');
    } elseif ($_SESSION['user_type'] == 'Admin') {
        header('Location: dashboard_admin.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VDP School ERP - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <form action="process_login.php" method="POST" class="login-form">
            <h2>VDP School ERP Login</h2>
            <div class="form-group">
                <label for="user_id">User ID:</label>
                <input type="text" id="user_id" name="user_id" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="user_type">I am a:</label>
                <select id="user_type" name="user_type" required>
                    <option value="Student">Student</option>
                    <option value="Teacher">Teacher</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="login-button">Log In</button>
            <div class="links">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
            <?php if (isset($_GET['error'])): ?>
                <p class="error-message">Invalid User ID, Password, or User Type.</p>
            <?php endif; ?>
        </form>
        <button id="help-button" class="help-button">Support & Help</button>
    </div>

    <div id="help-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Support and Help</h2>
            <p>For assistance, please contact:</p>
            <p>Email: support@VDPschool.com</p>
            <p>Phone: +91 98765 43210</p>
        </div>
    </div>

    <script>
        const helpButton = document.getElementById('help-button');
        const helpModal = document.getElementById('help-modal');
        const closeButton = document.querySelector('.close-button');

        helpButton.onclick = function() {
            helpModal.style.display = 'block';
        }

        closeButton.onclick = function() {
            helpModal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == helpModal) {
                helpModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>