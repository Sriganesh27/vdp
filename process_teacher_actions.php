<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Teacher') {
    header('Location: index.php');
    exit();
}

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db();
    $teacher_id = $_SESSION['user_id'];
    $active_tab = $_POST['active_tab'] ?? 'Students'; // Default tab
    $redirect_url = "dashboard_teacher.php?active_tab=" . urlencode($active_tab);
    $message = '';

    // Handle adding a new assignment
    if (isset($_POST['add_assignment'])) {
        $class_name = $_POST['class_name'];
        $subject_name = $_POST['subject_name'];
        $title = $_POST['title'];
        $due_date = $_POST['due_date'];
        
        $stmt = $conn->prepare("INSERT INTO assignments (teacher_id, class_name, subject_name, title, due_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $teacher_id, $class_name, $subject_name, $title, $due_date);
        if ($stmt->execute()) {
            $message = "&success=Assignment created successfully!";
        } else {
            $message = "&error=Failed to create assignment.";
        }
    }

    // Handle marking attendance
    if (isset($_POST['mark_attendance'])) {
        $class_name = $_POST['class_name'];
        $attendance_date = $_POST['attendance_date'];
        $attendance_data = $_POST['attendance'];

        $stmt = $conn->prepare("
            INSERT INTO attendance (student_id, teacher_id, class_name, attendance_date, status) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status)
        ");

        foreach ($attendance_data as $student_id => $status) {
            $stmt->bind_param("sssss", $student_id, $teacher_id, $class_name, $attendance_date, $status);
            $stmt->execute();
        }
        $message = "&success=Attendance marked successfully!";
    }
    
    $conn->close();
    header("Location: " . $redirect_url . $message);
    exit();
}

// Redirect back to the teacher dashboard if not a POST request
header("Location: dashboard_teacher.php");
exit();
?>