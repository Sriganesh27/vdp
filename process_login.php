<?php
session_start();
require 'db_connect.php'; // Include the database connection file

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db(); // Connect to the database FIRST

    // Sanitize user inputs to prevent SQL injection and other attacks
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $user_type = $_POST['user_type'];

    // Determine which table to query based on user type
    $table_name = "";
    switch ($user_type) {
        case 'Student':
            $table_name = "students";
            break;
        case 'Teacher':
            $table_name = "teachers";
            break;
        case 'Admin':
            $table_name = "admins";
            break;
        default:
            header("Location: index.php?error=1");
            exit();
    }

    // Prepare a secure SQL statement
    $sql = "SELECT * FROM $table_name WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Verify the hashed password from the database against the user's input
        if (password_verify($password, $user['password'])) {
            // Authentication successful, set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_type'] = $user_type;

            // Redirect to the appropriate dashboard
            if ($user_type == 'Student') {
                header("Location: dashboard_student.php");
            } elseif ($user_type == 'Teacher') {
                header("Location: dashboard_teacher.php");
            } elseif ($user_type == 'Admin') {
                header("Location: dashboard_admin.php");
            }
            exit();
        } else {
            // Password verification failed
            header("Location: index.php?error=1");
            exit();
        }
    } else {
        // User not found in the database
        header("Location: index.php?error=1");
        exit();
    }

    $conn->close();
} else {
    // If someone tries to access this page directly, redirect them
    header("Location: index.php");
    exit();
}
?>