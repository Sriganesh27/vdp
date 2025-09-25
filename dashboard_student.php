<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Student') {
    header('Location: index.php');
    exit();
}

require 'db_connect.php';
$conn = connect_db();
$student_id = $_SESSION['user_id'];

// --- DATA FETCHING ---

// 1. Fetch Student's Profile
$stmt_student = $conn->prepare("SELECT user_id, name, class FROM students WHERE user_id = ?");
$stmt_student->bind_param("s", $student_id);
$stmt_student->execute();
$student_info = $stmt_student->get_result()->fetch_assoc();
$student_class = $student_info['class'] ?? '';
$student_name = $student_info['name'] ?? 'Student';

// 2. Fetch Assignments for the student's class
$assignments = [];
if ($student_class) {
    $stmt_assignments = $conn->prepare("SELECT subject_name, title, due_date FROM assignments WHERE class_name = ? ORDER BY due_date DESC");
    $stmt_assignments->bind_param("s", $student_class);
    $stmt_assignments->execute();
    $assignments = $stmt_assignments->get_result()->fetch_all(MYSQLI_ASSOC);
}

// 3. Fetch and Process Attendance Data
$attendance_summary = [];
$stmt_attendance = $conn->prepare("
    SELECT 
        DATE_FORMAT(attendance_date, '%Y-%m') AS month_year,
        status,
        COUNT(*) as count
    FROM attendance
    WHERE student_id = ?
    GROUP BY month_year, status
    ORDER BY month_year DESC
");
$stmt_attendance->bind_param("s", $student_id);
$stmt_attendance->execute();
$attendance_results = $stmt_attendance->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($attendance_results as $row) {
    $month_name = date('F Y', strtotime($row['month_year'] . '-01'));
    if (!isset($attendance_summary[$month_name])) {
        $attendance_summary[$month_name] = ['Present' => 0, 'Absent' => 0, 'Late' => 0];
    }
    $attendance_summary[$month_name][$row['status']] = $row['count'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - VDP School ERP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($student_name); ?></h1>
            <a href="logout.php" class="login-button" style="width: auto; max-width: 150px;">Log Out</a>
        </div>
        
        <div class="dashboard-sections">
            <div class="section-card">
                <h3>Profile</h3>
                <p><strong>User ID:</strong> <?php echo htmlspecialchars($student_info['user_id'] ?? 'N/A'); ?></p>
                <p><strong>Class:</strong> <?php echo htmlspecialchars($student_info['class'] ?? 'N/A'); ?></p>
            </div>
            
            <div class="section-card">
                <h3>Quick Links</h3>
                <button class="login-button" style="width: 100%; margin-bottom: 10px;" onclick="openTab(event, 'Assignments')">View Assignments</button>
                <button class="login-button" style="width: 100%;" onclick="openTab(event, 'Attendance')">View Attendance</button>
            </div>
        </div>

        <div class="tab-links" style="margin-top: 20px;">
            <button class="tab-link active" onclick="openTab(event, 'Assignments')" id="defaultOpen">Assignments</button>
            <button class="tab-link" onclick="openTab(event, 'Attendance')">Attendance</button>
        </div>

        <div id="Assignments" class="tab-content active">
            <h3>Pending Assignments</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Title</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($assignments)): ?>
                            <?php foreach ($assignments as $assignment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['due_date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3">No pending assignments found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="Attendance" class="tab-content">
            <h3>Attendance Summary</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attendance_summary)): ?>
                            <tr><td colspan="4">No attendance records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($attendance_summary as $month => $summary): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($month); ?></td>
                                    <td><?php echo htmlspecialchars($summary['Present']); ?></td>
                                    <td><?php echo htmlspecialchars($summary['Absent']); ?></td>
                                    <td><?php echo htmlspecialchars($summary['Late']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <script>
        function openTab(evt, tabName) {
            let i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tab-link");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }
        document.getElementById("defaultOpen").click();
    </script>
</body>
</html>