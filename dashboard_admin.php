<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Admin') {
    header('Location: index.php');
    exit();
}

require 'db_connect.php';
$conn = connect_db();

// --- NOTIFICATION HANDLING ---
$notification = '';
if (isset($_SESSION['notification'])) {
    $notification = $_SESSION['notification'];
    unset($_SESSION['notification']);
}

// --- FORM HANDLING LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirect_tab = 'UserManagement'; // Default redirect
    $redirect_subtab = '';

    // UPDATE Student
    if (isset($_POST['update_student'])) {
        $user_id = $_POST['student_user_id'];
        $name = $_POST['student_name'];
        $class = $_POST['student_class'];
        $email = $_POST['student_email'];
        $mobile = $_POST['student_mobile'];
        $stmt = $conn->prepare("UPDATE students SET name = ?, class = ?, email = ?, mobile_number = ? WHERE user_id = ?");
        $stmt->bind_param("sssss", $name, $class, $email, $mobile, $user_id);
        if ($stmt->execute()) $_SESSION['notification'] = "Student updated successfully!";
        $redirect_subtab = 'Students';
    }
    // ADD Student
    elseif (isset($_POST['add_student'])) {
        $user_id = $_POST['new_student_user_id'];
        $name = $_POST['new_student_name'];
        $class = $_POST['new_student_class'];
        $email = $_POST['new_student_email'];
        $mobile = $_POST['new_student_mobile'];
        $password = password_hash($_POST['new_student_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO students (user_id, name, class, email, mobile_number, password) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $user_id, $name, $class, $email, $mobile, $password);
        if ($stmt->execute()) $_SESSION['notification'] = "Student added successfully!";
        else $_SESSION['notification'] = "Error adding student: " . $conn->error;
        $redirect_subtab = 'Students';
    }
    // UPDATE Teacher
    elseif (isset($_POST['update_teacher'])) {
        $user_id = $_POST['teacher_user_id'];
        $name = $_POST['teacher_name'];
        $email = $_POST['teacher_email'];
        $mobile = $_POST['teacher_mobile'];
        $stmt = $conn->prepare("UPDATE teachers SET name = ?, email = ?, mobile_number = ? WHERE user_id = ?");
        $stmt->bind_param("ssss", $name, $email, $mobile, $user_id);
        if ($stmt->execute()) $_SESSION['notification'] = "Teacher updated successfully!";
        $redirect_subtab = 'Teachers';
    }
    // ADD Teacher
    elseif (isset($_POST['add_teacher'])) {
        $user_id = $_POST['new_teacher_user_id'];
        $name = $_POST['new_teacher_name'];
        $email = $_POST['new_teacher_email'];
        $mobile = $_POST['new_teacher_mobile'];
        $password = password_hash($_POST['new_teacher_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO teachers (user_id, name, email, mobile_number, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $user_id, $name, $email, $mobile, $password);
        if ($stmt->execute()) $_SESSION['notification'] = "Teacher added successfully!";
        else $_SESSION['notification'] = "Error adding teacher: " . $conn->error;
        $redirect_subtab = 'Teachers';
    }
    // UPDATE Subject
    elseif (isset($_POST['update_subject'])) {
        $id = $_POST['subject_id'];
        $name = $_POST['subject_name'];
        $stmt = $conn->prepare("UPDATE subjects SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $id);
        if ($stmt->execute()) $_SESSION['notification'] = "Subject updated successfully!";
        $redirect_subtab = 'Subjects';
    }
    // ADD Subject
    elseif (isset($_POST['add_subject'])) {
        $name = $_POST['new_subject_name'];
        $stmt = $conn->prepare("INSERT INTO subjects (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) $_SESSION['notification'] = "Subject added successfully!";
        $redirect_subtab = 'Subjects';
    }
    // Add Lesson Schedule
    elseif (isset($_POST['add_lesson_schedule'])) {
        // Redirection handled in process_lesson_schedule.php
        // The following exit prevents further code execution in this file after POST
        header("Location: process_lesson_schedule.php");
        exit();
    }
    
    header("Location: dashboard_admin.php?tab={$redirect_tab}&subtab={$redirect_subtab}");
    exit();
}

// --- DATA FETCHING ---
$students_list = $conn->query("SELECT user_id, name, class, email, mobile_number FROM students ORDER BY class, name")->fetch_all(MYSQLI_ASSOC);
$teachers_list = $conn->query("SELECT user_id, name, email, mobile_number FROM teachers ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$subjects_list = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$lesson_schedules = $conn->query("SELECT ls.id, ls.lesson_name, t.name as teacher_name, ls.class_name, ls.subject_name, ls.total_periods, ls.start_date, ls.end_date 
                                    FROM lesson_schedules ls JOIN teachers t ON ls.teacher_id = t.user_id 
                                    ORDER BY ls.start_date DESC")->fetch_all(MYSQLI_ASSOC);

// Fetch all classes for dropdowns (unique classes from students table)
$classes_result = $conn->query("SELECT DISTINCT class FROM students ORDER BY class");
$all_classes = $classes_result->fetch_all(MYSQLI_ASSOC);

// Fetch all subjects for dropdowns
$all_subjects = $subjects_list; 

// Fetch all teachers for dropdowns
$all_teachers = $teachers_list; 

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - VDP School ERP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <a href="logout.php" class="login-button" style="width: auto; max-width: 150px;">Log Out</a>
        </div>

        <?php if ($notification): ?>
            <p class="error-message" style="color: green;"><?php echo htmlspecialchars($notification); ?></p>
        <?php endif; ?>

        <div class="tab-links">
            <button class="tab-link active" onclick="openTab(event, 'UserManagement')" id="userTab">Users & Subjects</button>
            <button class="tab-link" onclick="openTab(event, 'LessonManagement')" id="lessonTab">Lesson Schedules</button>
        </div>

        <div id="UserManagement" class="tab-content active">
            <h2>User and Subject Management</h2>
            <div class="tab-links sub-tabs">
                <button class="sub-tab-link active" onclick="openSubTab(event, 'Students')" id="studentSubTab">Students</button>
                <button class="sub-tab-link" onclick="openSubTab(event, 'Teachers')" id="teacherSubTab">Teachers</button>
                <button class="sub-tab-link" onclick="openSubTab(event, 'Subjects')" id="subjectSubTab">Subjects</button>
            </div>

            <div id="Students" class="sub-tab-content active">
                <h3>Students Management</h3>
                <button class="login-button" style="width: auto; max-width: 180px; margin-bottom: 15px;" onclick="openModal('addStudentModal')">Add New Student</button>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Email</th>
                                <th>Mobile</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students_list)): ?>
                                <?php foreach ($students_list as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['mobile_number']); ?></td>
                                        <td><button onclick="openModal('updateStudentModal_<?php echo $student['user_id']; ?>')">Edit</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6">No students found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="Teachers" class="sub-tab-content">
                <h3>Teachers Management</h3>
                <button class="login-button" style="width: auto; max-width: 180px; margin-bottom: 15px;" onclick="openModal('addTeacherModal')">Add New Teacher</button>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Mobile</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($teachers_list)): ?>
                                <?php foreach ($teachers_list as $teacher): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($teacher['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['mobile_number']); ?></td>
                                        <td><button onclick="openModal('updateTeacherModal_<?php echo $teacher['user_id']; ?>')">Edit</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5">No teachers found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="Subjects" class="sub-tab-content">
                <h3>Subjects Management</h3>
                <button class="login-button" style="width: auto; max-width: 180px; margin-bottom: 15px;" onclick="openModal('addSubjectModal')">Add New Subject</button>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($subjects_list)): ?>
                                <?php foreach ($subjects_list as $subject): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($subject['id']); ?></td>
                                        <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                        <td><button onclick="openModal('updateSubjectModal_<?php echo $subject['id']; ?>')">Edit</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3">No subjects found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="LessonManagement" class="tab-content">
            <h2>Lesson Schedule Management</h2>
            <button class="login-button" style="width: auto; max-width: 180px; margin-bottom: 15px;" onclick="openModal('addLessonScheduleModal')">Schedule New Lesson</button>

            <h3>Lesson Schedules</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Lesson Name</th>
                            <th>Teacher</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Total Periods</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($lesson_schedules)): ?>
                            <?php foreach ($lesson_schedules as $schedule): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($schedule['id']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['lesson_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['total_periods']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['start_date']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['end_date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8">No lesson schedules found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="addStudentModal" class="modal">
            <div class="modal-content">
                <span class="close-button" onclick="closeModal('addStudentModal')">&times;</span>
                <h2>Add New Student</h2>
                <form action="dashboard_admin.php" method="POST">
                    <input type="hidden" name="add_student" value="1">
                    <div class="form-group"><label for="new_student_user_id">User ID:</label><input type="text" name="new_student_user_id" required></div>
                    <div class="form-group"><label for="new_student_name">Name:</label><input type="text" name="new_student_name" required></div>
                    <div class="form-group">
                        <label for="new_student_class">Class:</label>
                        <select name="new_student_class" required>
                            <?php foreach ($all_classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class['class']); ?>"><?php echo htmlspecialchars($class['class']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label for="new_student_email">Email:</label><input type="email" name="new_student_email" required></div>
                    <div class="form-group"><label for="new_student_mobile">Mobile:</label><input type="text" name="new_student_mobile"></div>
                    <div class="form-group"><label for="new_student_password">Password (Temporary):</label><input type="password" name="new_student_password" required></div>
                    <button type="submit" class="login-button">Add Student</button>
                </form>
            </div>
        </div>

        <?php foreach ($students_list as $student): ?>
            <div id="updateStudentModal_<?php echo $student['user_id']; ?>" class="modal">
                <div class="modal-content">
                    <span class="close-button" onclick="closeModal('updateStudentModal_<?php echo $student['user_id']; ?>')">&times;</span>
                    <h2>Update Student: <?php echo htmlspecialchars($student['user_id']); ?></h2>
                    <form action="dashboard_admin.php" method="POST">
                        <input type="hidden" name="update_student" value="1">
                        <input type="hidden" name="student_user_id" value="<?php echo htmlspecialchars($student['user_id']); ?>">
                        <div class="form-group"><label for="student_name">Name:</label><input type="text" name="student_name" value="<?php echo htmlspecialchars($student['name']); ?>" required></div>
                        <div class="form-group">
                            <label for="student_class">Class:</label>
                            <select name="student_class" required>
                                <?php foreach ($all_classes as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class['class']); ?>" <?php echo ($class['class'] == $student['class']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label for="student_email">Email:</label><input type="email" name="student_email" value="<?php echo htmlspecialchars($student['email']); ?>" required></div>
                        <div class="form-group"><label for="student_mobile">Mobile:</label><input type="text" name="student_mobile" value="<?php echo htmlspecialchars($student['mobile_number']); ?>"></div>
                        <button type="submit" class="login-button">Save Changes</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <div id="addTeacherModal" class="modal">
            <div class="modal-content">
                <span class="close-button" onclick="closeModal('addTeacherModal')">&times;</span>
                <h2>Add New Teacher</h2>
                <form action="dashboard_admin.php" method="POST">
                    <input type="hidden" name="add_teacher" value="1">
                    <div class="form-group"><label for="new_teacher_user_id">User ID:</label><input type="text" name="new_teacher_user_id" required></div>
                    <div class="form-group"><label for="new_teacher_name">Name:</label><input type="text" name="new_teacher_name" required></div>
                    <div class="form-group"><label for="new_teacher_email">Email:</label><input type="email" name="new_teacher_email" required></div>
                    <div class="form-group"><label for="new_teacher_mobile">Mobile:</label><input type="text" name="new_teacher_mobile"></div>
                    <div class="form-group"><label for="new_teacher_password">Password (Temporary):</label><input type="password" name="new_teacher_password" required></div>
                    <button type="submit" class="login-button">Add Teacher</button>
                </form>
            </div>
        </div>

        <?php foreach ($teachers_list as $teacher): ?>
            <div id="updateTeacherModal_<?php echo $teacher['user_id']; ?>" class="modal">
                <div class="modal-content">
                    <span class="close-button" onclick="closeModal('updateTeacherModal_<?php echo $teacher['user_id']; ?>')">&times;</span>
                    <h2>Update Teacher: <?php echo htmlspecialchars($teacher['user_id']); ?></h2>
                    <form action="dashboard_admin.php" method="POST">
                        <input type="hidden" name="update_teacher" value="1">
                        <input type="hidden" name="teacher_user_id" value="<?php echo htmlspecialchars($teacher['user_id']); ?>">
                        <div class="form-group"><label for="teacher_name">Name:</label><input type="text" name="teacher_name" value="<?php echo htmlspecialchars($teacher['name']); ?>" required></div>
                        <div class="form-group"><label for="teacher_email">Email:</label><input type="email" name="teacher_email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required></div>
                        <div class="form-group"><label for="teacher_mobile">Mobile:</label><input type="text" name="teacher_mobile" value="<?php echo htmlspecialchars($teacher['mobile_number']); ?>"></div>
                        <button type="submit" class="login-button">Save Changes</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <div id="addSubjectModal" class="modal">
            <div class="modal-content">
                <span class="close-button" onclick="closeModal('addSubjectModal')">&times;</span>
                <h2>Add New Subject</h2>
                <form action="dashboard_admin.php" method="POST">
                    <input type="hidden" name="add_subject" value="1">
                    <div class="form-group"><label for="new_subject_name">Subject Name:</label><input type="text" name="new_subject_name" required></div>
                    <button type="submit" class="login-button">Add Subject</button>
                </form>
            </div>
        </div>

        <?php foreach ($subjects_list as $subject): ?>
            <div id="updateSubjectModal_<?php echo $subject['id']; ?>" class="modal">
                <div class="modal-content">
                    <span class="close-button" onclick="closeModal('updateSubjectModal_<?php echo $subject['id']; ?>')">&times;</span>
                    <h2>Update Subject: <?php echo htmlspecialchars($subject['name']); ?></h2>
                    <form action="dashboard_admin.php" method="POST">
                        <input type="hidden" name="update_subject" value="1">
                        <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject['id']); ?>">
                        <div class="form-group"><label for="subject_name">Subject Name:</label><input type="text" name="subject_name" value="<?php echo htmlspecialchars($subject['name']); ?>" required></div>
                        <button type="submit" class="login-button">Save Changes</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <div id="addLessonScheduleModal" class="modal">
            <div class="modal-content">
                <span class="close-button" onclick="closeModal('addLessonScheduleModal')">&times;</span>
                <h2>Schedule New Lesson</h2>
                <form action="process_lesson_schedule.php" method="POST">
                    <input type="hidden" name="add_lesson_schedule" value="1">
                    <div class="form-group"><label for="lesson_name">Lesson Name:</label><input type="text" name="lesson_name" required></div>
                    
                    <div class="form-group">
                        <label for="teacher_id">Teacher:</label>
                        <select name="teacher_id" required>
                            <?php foreach ($all_teachers as $teacher): ?>
                                <option value="<?php echo htmlspecialchars($teacher['user_id']); ?>"><?php echo htmlspecialchars($teacher['name']); ?> (<?php echo htmlspecialchars($teacher['user_id']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_name">Class:</label>
                        <select name="class_name" required>
                            <?php foreach ($all_classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class['class']); ?>"><?php echo htmlspecialchars($class['class']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject_name">Subject:</label>
                        <select name="subject_name" required>
                            <?php foreach ($all_subjects as $subject): ?>
                                <option value="<?php echo htmlspecialchars($subject['name']); ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group"><label for="total_periods">Total Periods:</label><input type="number" name="total_periods" min="1" required></div>
                    <div class="form-group"><label for="start_date">Start Date:</label><input type="date" name="start_date" required></div>
                    <div class="form-group"><label for="end_date">End Date:</label><input type="date" name="end_date" required></div>
                    
                    <button type="submit" class="login-button">Schedule Lesson</button>
                </form>
            </div>
        </div>


    </div>
    <script>
        function openTab(evt, tabName) {
            let i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) tabcontent[i].style.display = "none";
            tablinks = document.getElementsByClassName("tab-link");
            for (i = 0; i < tablinks.length; i++) tablinks[i].className = tablinks[i].className.replace(" active", "");
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";

            // If switching to UserManagement, ensure a sub-tab is active
            if (tabName === 'UserManagement') {
                const subtab = document.getElementById('studentSubTab');
                if (subtab) subtab.click();
            }
        }
        
        function openSubTab(evt, subTabName) {
            let i, subtabcontent, subtablinks;
            subtabcontent = document.getElementsByClassName("sub-tab-content");
            for (i = 0; i < subtabcontent.length; i++) subtabcontent[i].style.display = "none";
            subtablinks = document.getElementsByClassName("sub-tab-link");
            for (i = 0; i < subtablinks.length; i++) subtablinks[i].className = subtablinks[i].className.replace(" active", "");
            document.getElementById(subTabName).style.display = "block";
            evt.currentTarget.className += " active";
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let i = 0; i < modals.length; i++) {
                if (event.target == modals[i]) {
                    modals[i].style.display = "none";
                }
            }
        }
        
        // Handle opening the correct tab on page load based on URL parameters
        window.onload = function() {
            const params = new URLSearchParams(window.location.search);
            const tab = params.get('tab');
            const subtab = params.get('subtab');

            if (tab === 'UserManagement') {
                document.getElementById('userTab').click();
                if (subtab === 'Students') document.getElementById('studentSubTab').click();
                else if (subtab === 'Teachers') document.getElementById('teacherSubTab').click();
                else if (subtab === 'Subjects') document.getElementById('subjectSubTab').click();
                else document.getElementById('studentSubTab').click(); // Default sub-tab
            } else if (tab === 'LessonManagement') {
                document.getElementById('lessonTab').click();
            } else {
                document.getElementById('userTab').click(); // Default main tab
                document.getElementById('studentSubTab').click(); // Default sub-tab
            }
        };
    </script>
</body>
</html>