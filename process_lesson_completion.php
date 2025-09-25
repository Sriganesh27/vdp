<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Teacher') {
    header('Location: index.php');
    exit();
}

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connect_db();
    
    $active_tab = $_POST['active_tab'] ?? 'Lessons';
    $redirect_base = "dashboard_teacher.php?active_tab=" . urlencode($active_tab);

    $lesson_id = $_POST['lesson_id'];
    $periods_completed = $_POST['periods_completed'];
    $date_completed = $_POST['date_completed'];

    // Check if the lesson belongs to the logged-in teacher
    $check_sql = "SELECT id FROM lesson_schedules WHERE id = ? AND teacher_id = ?";
    $stmt_check = $conn->prepare($check_sql);
    $stmt_check->bind_param("is", $lesson_id, $_SESSION['user_id']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $sql = "INSERT INTO lesson_completion (lesson_schedule_id, periods_completed, date_completed) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $lesson_id, $periods_completed, $date_completed);

        if ($stmt->execute()) {
            header("Location: {$redirect_base}&success=Lesson completion recorded successfully!");
        } else {
            header("Location: {$redirect_base}&error=Failed to record lesson completion.");
        }
    } else {
        header("Location: {$redirect_base}&error=Invalid lesson ID or unauthorized access.");
    }
    
    $conn->close();
    exit();
} else {
    header("Location: dashboard_teacher.php");
    exit();
}
?>