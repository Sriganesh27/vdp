<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Teacher') {
    header('Location: index.php');
    exit();
}
require 'db_connect.php';
$conn = connect_db();
$teacher_id = $_SESSION['user_id'];
$teacher_name_stmt = $conn->prepare("SELECT name FROM teachers WHERE user_id = ?");
$teacher_name_stmt->bind_param("s", $teacher_id);
$teacher_name_stmt->execute();
$teacher_name_result = $teacher_name_stmt->get_result();
$teacher_info = $teacher_name_result->fetch_assoc();
$teacher_name = $teacher_info['name'] ?? $teacher_id;

// --- NOTIFICATION HANDLING ---
$notification = '';
if (isset($_SESSION['notification'])) {
    $notification = $_SESSION['notification'];
    unset($_SESSION['notification']);
}

// --- FORM HANDLING LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle Attendance Submission
    if (isset($_POST['submit_attendance'])) {
        $class_name = $_POST['class_name'];
        $attendance_date = $_POST['attendance_date'];
        
        $conn->begin_transaction();
        try {
            // Delete existing attendance for the class, date, and teacher to prevent duplicates
            $stmt_delete = $conn->prepare("DELETE FROM attendance WHERE class_name = ? AND attendance_date = ? AND teacher_id = ?");
            $stmt_delete->bind_param("sss", $class_name, $attendance_date, $teacher_id);
            $stmt_delete->execute();

            foreach ($_POST['attendance'] as $student_id => $status) {
                // FIX: Added 'teacher_id' to the INSERT statement
                $stmt_insert = $conn->prepare("INSERT INTO attendance (student_id, class_name, attendance_date, status, teacher_id) VALUES (?, ?, ?, ?, ?)");
                $stmt_insert->bind_param("sssss", $student_id, $class_name, $attendance_date, $status, $teacher_id);
                $stmt_insert->execute();
            }
            $conn->commit();
            $_SESSION['notification'] = "Attendance recorded successfully for {$class_name} on {$attendance_date}!";
            header("Location: dashboard_teacher.php?active_tab=Attendance");
            exit();
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            $_SESSION['notification'] = "Error recording attendance: " . $exception->getMessage();
            header("Location: dashboard_teacher.php?active_tab=Attendance");
            exit();
        }
    }
}


// --- DATA FETCHING ---

// Fetch classes taught by this teacher from their scheduled lessons
$classes_query = "SELECT DISTINCT class_name FROM lesson_schedules WHERE teacher_id = ? ORDER BY class_name";
$stmt_classes = $conn->prepare($classes_query);
$stmt_classes->bind_param("s", $teacher_id);
$stmt_classes->execute();
$teacher_classes = $stmt_classes->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch all students for the classes this teacher teaches
$students_by_class = [];
if (!empty($teacher_classes)) {
    $class_list = array_column($teacher_classes, 'class_name');
    $placeholders = implode(',', array_fill(0, count($class_list), '?'));
    $sql_students = "SELECT user_id, name, class, mobile_number FROM students WHERE class IN ($placeholders) ORDER BY class, name";
    $stmt_students = $conn->prepare($sql_students);
    $stmt_students->bind_param(str_repeat('s', count($class_list)), ...$class_list);
    $stmt_students->execute();
    $students_result = $stmt_students->get_result();
    while ($row = $students_result->fetch_assoc()) {
        $students_by_class[$row['class']][] = $row;
    }
}

// Fetch all lesson schedules for this teacher
$lessons_query = "SELECT id, lesson_name, class_name, subject_name, total_periods, start_date, end_date FROM lesson_schedules WHERE teacher_id = ? ORDER BY start_date DESC";
$stmt_lessons = $conn->prepare($lessons_query);
$stmt_lessons->bind_param("s", $teacher_id);
$stmt_lessons->execute();
$lessons = $stmt_lessons->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .tab-bar {
            display: flex;
            justify-content: center;
            border-bottom: 2px solid #ddd;
            margin-bottom: 20px;
        }
        .tab-link {
            padding: 15px 30px;
            cursor: pointer;
            background-color: #f1f1f1;
            border: none;
            outline: none;
            transition: background-color 0.3s;
            font-size: 16px;
            font-weight: bold;
            color: #555;
        }
        .tab-link:hover {
            background-color: #ddd;
        }
        .tab-link.active {
            background-color: #fff;
            border-bottom: 2px solid #007bff;
            color: #007bff;
        }
        .tab-content {
            display: none;
            padding: 20px;
            border: 1px solid #ddd;
            border-top: none;
            background-color: #fff;
            border-radius: 0 0 8px 8px;
        }
        .form-section, .data-table {
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .notification {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
        }
        .notification.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        .notification.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        .dashboard-container {
            max-width: 1200px;
        }
        .student-filter {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 20px;
        }
        .attendance-form-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .attendance-select-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }
        .form-group {
            flex: 1;
        }
        @media (max-width: 768px) {
            .tab-bar {
                flex-direction: column;
                border-bottom: none;
            }
            .tab-link {
                border-bottom: 1px solid #ddd;
            }
            .tab-link.active {
                border-bottom: 2px solid #007bff;
            }
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($teacher_name); ?>!</h1>
            <a href="logout.php" class="logout-button">Log Out</a>
        </div>
        
        <?php if ($notification): ?>
            <div class="notification <?php echo strpos($notification, 'Error') === false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($notification); ?>
            </div>
        <?php endif; ?>

        <div class="tab-bar">
            <button class="tab-link active" onclick="openTab(event, 'Students')">Students</button>
            <button class="tab-link" onclick="openTab(event, 'Lessons')">Lessons</button>
            <button class="tab-link" onclick="openTab(event, 'Attendance')">Attendance</button>
        </div>

        <!-- Students Section -->
        <div id="Students" class="tab-content" style="display: block;">
            <h2>Your Students</h2>
            <div class="student-filter">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="class-select">Filter by Class:</label>
                    <select id="class-select" onchange="filterStudents(this.value)">
                        <option value="all">All Classes</option>
                        <?php foreach ($teacher_classes as $class): ?>
                            <option value="<?php echo htmlspecialchars($class['class_name']); ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="student-search">Search by Name:</label>
                    <input type="text" id="student-search" onkeyup="searchStudents(this.value)" placeholder="Enter student name...">
                </div>
            </div>
            <div class="data-table">
                <table id="students-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th>Mobile Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students_by_class)): ?>
                            <tr><td colspan="4">No students found for your classes.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students_by_class as $class_name => $students): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr data-class="<?php echo htmlspecialchars($class_name); ?>" data-name="<?php echo htmlspecialchars(strtolower($student['name'])); ?>">
                                        <td><?php echo htmlspecialchars($student['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td><?php echo htmlspecialchars($student['mobile_number']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Lessons Section -->
        <div id="Lessons" class="tab-content">
            <h2>Your Lesson Schedules</h2>
            <?php if (empty($lessons)): ?>
                <p>No lesson schedules found.</p>
            <?php else: ?>
                <?php foreach ($lessons as $lesson): ?>
                    <div class="section-card lesson-card">
                        <h3><?php echo htmlspecialchars($lesson['lesson_name']); ?></h3>
                        <p><strong>Class:</strong> <?php echo htmlspecialchars($lesson['class_name']); ?></p>
                        <p><strong>Subject:</strong> <?php echo htmlspecialchars($lesson['subject_name']); ?></p>
                        <p><strong>Total Periods:</strong> <?php echo htmlspecialchars($lesson['total_periods']); ?></p>
                        <p><strong>Duration:</strong> <?php echo htmlspecialchars($lesson['start_date']); ?> to <?php echo htmlspecialchars($lesson['end_date']); ?></p>
                        
                        <div class="form-section">
                            <h4>Mark Lesson Completion</h4>
                            <form action="process_lesson_completion.php" method="POST">
                                <input type="hidden" name="lesson_id" value="<?php echo htmlspecialchars($lesson['id']); ?>">
                                <input type="hidden" name="active_tab" value="Lessons">
                                <div class="form-group">
                                    <label for="periods_completed_<?php echo $lesson['id']; ?>">Periods Completed:</label>
                                    <input type="number" id="periods_completed_<?php echo $lesson['id']; ?>" name="periods_completed" min="1" required>
                                </div>
                                <div class="form-group">
                                    <label for="date_completed_<?php echo $lesson['id']; ?>">Date Completed:</label>
                                    <input type="date" id="date_completed_<?php echo $lesson['id']; ?>" name="date_completed" required>
                                </div>
                                <button type="submit" class="submit-button">Record Completion</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Attendance Section -->
        <div id="Attendance" class="tab-content">
            <h2>Mark Attendance</h2>
            <div class="attendance-form-container">
                <form id="attendance-select-form" class="attendance-select-form" onsubmit="return fetchStudentsForAttendance()">
                    <div class="form-group">
                        <label for="attendance-class">Select Class:</label>
                        <select id="attendance-class" name="class_name" required>
                            <option value="">--Select a Class--</option>
                            <?php foreach ($teacher_classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class['class_name']); ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="attendance-date">Select Date:</label>
                        <input type="date" id="attendance-date" name="attendance_date" required>
                    </div>
                    <button type="submit" class="submit-button">Load Students</button>
                </form>

                <form id="attendance-form" method="POST" style="display: none;">
                    <input type="hidden" name="submit_attendance">
                    <input type="hidden" name="class_name" id="attendance-form-class">
                    <input type="hidden" name="attendance_date" id="attendance-form-date">

                    <h3>Attendance for <span id="selected-class-display"></span> on <span id="selected-date-display"></span></h3>
                    <div class="data-table">
                        <table id="attendance-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Student rows will be inserted here by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="submit-button" style="margin-top: 20px;">Submit Attendance</button>
                </form>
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
            if (evt) {
                evt.currentTarget.className += " active";
            }
        }

        function filterStudents(selectedClass) {
            const table = document.getElementById('students-table');
            const rows = table.getElementsByTagName('tr');
            for (let i = 1; i < rows.length; i++) { // Start from 1 to skip the header row
                const row = rows[i];
                const studentClass = row.getAttribute('data-class');
                if (selectedClass === 'all' || studentClass === selectedClass) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        function searchStudents(searchText) {
            const table = document.getElementById('students-table');
            const rows = table.getElementsByTagName('tr');
            const filter = searchText.toLowerCase();
            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const studentName = row.getAttribute('data-name');
                const isClassVisible = row.style.display !== 'none';
                if (isClassVisible && studentName.indexOf(filter) > -1) {
                    row.style.display = '';
                } else if (isClassVisible) {
                    row.style.display = 'none';
                }
            }
        }

        function fetchStudentsForAttendance() {
            const classSelect = document.getElementById('attendance-class');
            const dateInput = document.getElementById('attendance-date');
            const selectedClass = classSelect.value;
            const selectedDate = dateInput.value;

            if (!selectedClass || !selectedDate) {
                return false;
            }

            // Get students from the in-memory PHP-generated table
            const allStudentRows = document.getElementById('students-table').getElementsByTagName('tr');
            const studentsInClass = [];
            for (let i = 1; i < allStudentRows.length; i++) {
                const row = allStudentRows[i];
                if (row.getAttribute('data-class') === selectedClass) {
                    const studentId = row.cells[0].innerText;
                    const studentName = row.cells[1].innerText;
                    studentsInClass.push({ id: studentId, name: studentName });
                }
            }

            const attendanceTableBody = document.getElementById('attendance-table').getElementsByTagName('tbody')[0];
            attendanceTableBody.innerHTML = ''; // Clear existing rows

            if (studentsInClass.length > 0) {
                document.getElementById('attendance-form-class').value = selectedClass;
                document.getElementById('attendance-form-date').value = selectedDate;
                document.getElementById('selected-class-display').innerText = selectedClass;
                document.getElementById('selected-date-display').innerText = selectedDate;

                studentsInClass.forEach(student => {
                    const row = attendanceTableBody.insertRow();
                    row.innerHTML = `
                        <td>${student.name}</td>
                        <td>
                            <input type="radio" name="attendance[${student.id}]" value="Present" required> Present
                            <input type="radio" name="attendance[${student.id}]" value="Absent"> Absent
                            <input type="radio" name="attendance[${student.id}]" value="Late"> Late
                        </td>
                    `;
                });
                document.getElementById('attendance-form').style.display = 'block';
            } else {
                attendanceTableBody.innerHTML = '<tr><td colspan="2">No students found for this class.</td></tr>';
                document.getElementById('attendance-form').style.display = 'block';
            }

            return false; // Prevent form submission
        }

        document.addEventListener("DOMContentLoaded", function() {
            <?php
                $active_tab = 'Students'; // Default tab
                if (isset($_GET['active_tab'])) {
                    $active_tab = $_GET['active_tab'];
                }
            ?>
            const tabToOpen = "<?php echo $active_tab; ?>";
            const tabLinks = document.getElementsByClassName("tab-link");
            let targetTab = null;
            for (let i = 0; i < tabLinks.length; i++) {
                if (tabLinks[i].getAttribute('onclick').includes("'" + tabToOpen + "'")) {
                    targetTab = tabLinks[i];
                    break;
                }
            }
            if (targetTab) {
                openTab(null, tabToOpen);
                targetTab.className += " active";
            }
        });

    </script>
</body>
</html>
