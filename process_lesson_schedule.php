<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Admin') {
    header('Location: index.php');
    exit();
}

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db();

    $lesson_name = $_POST['lesson_name'];
    $teacher_id = $_POST['teacher_id'];
    $class_name = $_POST['class_name'];
    $subject_name = $_POST['subject_name'];
    $total_periods = $_POST['total_periods'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Prepare a secure SQL statement
    $sql = "INSERT INTO lesson_schedules (lesson_name, teacher_id, class_name, subject_name, total_periods, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssiss", $lesson_name, $teacher_id, $class_name, $subject_name, $total_periods, $start_date, $end_date);
    
    // --- FIX: Added ?tab=LessonManagement to the redirect URL ---
    if ($stmt->execute()) {
        $_SESSION['notification'] = "Lesson schedule saved successfully!";
        header("Location: dashboard_admin.php?tab=LessonManagement");
        exit();
    } else {
        // In case of an error, you might want to show it on the same tab
        $_SESSION['notification'] = "Error: Failed to save lesson schedule.";
        header("Location: dashboard_admin.php?tab=LessonManagement");
        exit();
    }
    
    $conn->close();
} else {
    // If accessed directly, redirect to dashboard
    header("Location: dashboard_admin.php");
    exit();
}
?>
