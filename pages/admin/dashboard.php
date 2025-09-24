<?php
require_once '../../includes/config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

// Check if user is logged in and is an administrator
requireLogin();
checkUserType('administrator');

$admin_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_user':
                $user_data = [
                    'username' => sanitizeInput($_POST['username']),
                    'email' => sanitizeInput($_POST['email']),
                    'password' => $_POST['password'],
                    'first_name' => sanitizeInput($_POST['first_name']),
                    'last_name' => sanitizeInput($_POST['last_name']),
                    'phone' => sanitizeInput($_POST['phone']),
                    'user_type' => sanitizeInput($_POST['user_type'])
                ];
                
                // Add role-specific data
                switch ($user_data['user_type']) {
                    case 'student':
                        $user_data['student_number'] = sanitizeInput($_POST['student_number']);
                        $user_data['program'] = sanitizeInput($_POST['program']);
                        $user_data['year_of_study'] = intval($_POST['year_of_study']);
                        break;
                    case 'counselor':
                        $user_data['employee_id'] = sanitizeInput($_POST['employee_id']);
                        $user_data['department'] = sanitizeInput($_POST['department']);
                        $user_data['specialization'] = sanitizeInput($_POST['specialization']);
                        $user_data['office_location'] = sanitizeInput($_POST['office_location']);
                        break;
                    case 'administrator':
                        $user_data['employee_id'] = sanitizeInput($_POST['employee_id']);
                        $user_data['department'] = sanitizeInput($_POST['department']);
                        $user_data['access_level'] = sanitizeInput($_POST['access_level']);
                        break;
                }
                
                $auth = new Auth($db);
                $result = $auth->register($user_data);
                $message = $result['message'];
                $message_type = $result['success'] ? 'success' : 'error';
                break;
                
            case 'add_course':
                $course_data = [
                    'course_code' => sanitizeInput($_POST['course_code']),
                    'course_name' => sanitizeInput($_POST['course_name']),
                    'description' => sanitizeInput($_POST['description']),
                    'credits' => intval($_POST['credits']),
                    'prerequisites' => sanitizeInput($_POST['prerequisites']),
                    'department' => sanitizeInput($_POST['department']),
                    'semester_offered' => sanitizeInput($_POST['semester_offered'])
                ];
                
                if (addCourse($db, $course_data)) {
                    $message = 'Course added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add course.';
                    $message_type = 'error';
                }
                break;
                
            case 'add_academic_record':
                try {
                    $record_data = [
                        'student_id' => intval($_POST['student_id']),
                        'semester' => sanitizeInput($_POST['semester']),
                        'year' => intval($_POST['year']),
                        'course_code' => sanitizeInput($_POST['course_code']),
                        'course_name' => sanitizeInput($_POST['course_name']),
                        'credits' => intval($_POST['credits']),
                        'grade' => sanitizeInput($_POST['grade']),
                        'grade_points' => floatval($_POST['grade_points']),
                        'status' => sanitizeInput($_POST['status'])
                    ];
                    
                    $query = "INSERT INTO academic_records (student_id, semester, year, course_code, course_name, credits, grade, grade_points, status) 
                             VALUES (:student_id, :semester, :year, :course_code, :course_name, :credits, :grade, :grade_points, :status)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':student_id', $record_data['student_id']);
                    $stmt->bindParam(':semester', $record_data['semester']);
                    $stmt->bindParam(':year', $record_data['year']);
                    $stmt->bindParam(':course_code', $record_data['course_code']);
                    $stmt->bindParam(':course_name', $record_data['course_name']);
                    $stmt->bindParam(':credits', $record_data['credits']);
                    $stmt->bindParam(':grade', $record_data['grade']);
                    $stmt->bindParam(':grade_points', $record_data['grade_points']);
                    $stmt->bindParam(':status', $record_data['status']);
                    
                    if ($stmt->execute()) {
                        // Update student GPA
                        $gpa_query = "SELECT AVG(grade_points) as avg_gpa FROM academic_records WHERE student_id = :student_id AND grade_points IS NOT NULL";
                        $gpa_stmt = $db->prepare($gpa_query);
                        $gpa_stmt->bindParam(':student_id', $record_data['student_id']);
                        $gpa_stmt->execute();
                        $gpa_result = $gpa_stmt->fetch();
                        
                        if ($gpa_result && $gpa_result['avg_gpa']) {
                            $update_gpa_query = "UPDATE students SET gpa = :gpa WHERE student_id = :student_id";
                            $update_gpa_stmt = $db->prepare($update_gpa_query);
                            $update_gpa_stmt->bindParam(':gpa', round($gpa_result['avg_gpa'], 2));
                            $update_gpa_stmt->bindParam(':student_id', $record_data['student_id']);
                            $update_gpa_stmt->execute();
                        }
                        
                        $message = 'Academic record added successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to add academic record.';
                        $message_type = 'error';
                    }
                } catch (PDOException $e) {
                    $message = 'Failed to add academic record.';
                    $message_type = 'error';
                }
                break;
                
            case 'delete_user':
                $delete_user_id = intval($_POST['user_id']);
                
                try {
                    $db->beginTransaction();
                    
                    // Delete from role-specific tables first
                    $delete_queries = [
                        "DELETE FROM students WHERE user_id = :user_id",
                        "DELETE FROM counselors WHERE user_id = :user_id", 
                        "DELETE FROM administrators WHERE user_id = :user_id"
                    ];
                    
                    foreach ($delete_queries as $query) {
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':user_id', $delete_user_id);
                        $stmt->execute();
                    }
                    
                    // Delete from users table
                    $user_query = "DELETE FROM users WHERE user_id = :user_id";
                    $user_stmt = $db->prepare($user_query);
                    $user_stmt->bindParam(':user_id', $delete_user_id);
                    $user_stmt->execute();
                    
                    $db->commit();
                    $message = 'User deleted successfully!';
                    $message_type = 'success';
                } catch (PDOException $e) {
                    $db->rollback();
                    $message = 'Failed to delete user.';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get system statistics
$stats = getSystemStats($db);
$all_users = getAllUsers($db);
$all_courses = getAllCourses($db);

// Get all students from users table
try {
    $students_query = "SELECT user_id, first_name, last_name, email, phone FROM users WHERE user_type = 'student' ORDER BY first_name";
    $students_stmt = $db->prepare($students_query);
    $students_stmt->execute();
    $students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
}

// Get all appointments in the database, with student and counselor info
try {
    $appointments_query = "
        SELECT a.*, 
               s.first_name AS student_first_name, 
               s.last_name AS student_last_name,
               c.first_name AS counselor_first_name,
               c.last_name AS counselor_last_name
        FROM appointments a
        JOIN users s ON a.student_id = s.user_id AND s.user_type = 'student'
        JOIN users c ON a.counselor_id = c.user_id AND c.user_type = 'counselor'
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ";
    $appointments_stmt = $db->prepare($appointments_query);
    $appointments_stmt->execute();
    $appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
}

// Get all complaints in the database, with student info
try {
    $complaints_query = "
        SELECT c.*, u.first_name, u.last_name
        FROM complaints c
        JOIN users u ON c.student_id = u.user_id
        ORDER BY c.complaint_date DESC, c.complaint_time DESC
    ";
    $complaints_stmt = $db->prepare($complaints_query);
    $complaints_stmt->execute();
    $complaints = $complaints_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $complaints = [];
}

// Get students for academic records
$students_query = "SELECT s.student_id, u.first_name, u.last_name, s.student_number FROM students s JOIN users u ON s.user_id = u.user_id ORDER BY u.last_name, u.first_name";
$students_stmt = $db->prepare($students_query);
$students_stmt->execute();
$students_for_records = $students_stmt->fetchAll();

// Get academic records
try {
    $records_query = "SELECT ar.*, u.first_name, u.last_name, s.student_number 
                     FROM academic_records ar
                     JOIN students s ON ar.student_id = s.student_id
                     JOIN users u ON s.user_id = u.user_id
                     ORDER BY ar.year DESC, ar.semester DESC";
    $records_stmt = $db->prepare($records_query);
    $records_stmt->execute();
    $academic_records = $records_stmt->fetchAll();
} catch (PDOException $e) {
    $academic_records = [];
}

// Get attendance data (sample data for demonstration)
$attendance_data = [
    ['student' => 'John Doe', 'course' => 'CS101', 'present' => 18, 'total' => 20, 'percentage' => 90],
    ['student' => 'Jane Smith', 'course' => 'CS102', 'present' => 16, 'total' => 20, 'percentage' => 80],
    ['student' => 'Mike Johnson', 'course' => 'CS103', 'present' => 19, 'total' => 20, 'percentage' => 95]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Academic Counseling System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.5;
            color: #1a365d;
            background-color: #f5f7fa;
        }

        /* Header */
        .header {
            background: white;
            border-bottom: 1px solid #edf2f7;
            padding: 1rem 1.5rem;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-title {
            font-size: 28px;
            font-weight: bold;
            color: #1a365d;
            margin-bottom: 0.25rem;
        }

        .header-subtitle {
            font-size: 16px;
            color: #666;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: #666;
        }

        .logout-btn:hover {
            background: #f7fafc;
            border-color: #cbd5e0;
        }

        /* Main content */
        .main-content {
            padding: 1.5rem;
        }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .stat-content {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .stat-icon.bg-blue {
            background-color: #2e5bff;
        }

        .stat-icon.bg-teal {
            background-color: #008080;
        }

        .stat-icon.bg-teal-light {
            background-color: #4dc0b5;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 0.25rem;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #1a365d;
        }

        /* Tabs */
        .tabs-container {
            margin-top: 1.5rem;
        }

        .tabs-list {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            background: white;
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .tab-trigger {
            padding: 0.75rem 1rem;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.2s;
            color: #666;
        }

        .tab-trigger.active {
            background: #f7fafc;
            color: #1a365d;
            font-weight: 500;
        }

        .tab-trigger:hover:not(.active) {
            background: #f9fafb;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #edf2f7;
        }

        .card-header-content {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .card-title {
            font-size: 22px;
            font-weight: 600;
            color: #1a365d;
            margin-bottom: 0.25rem;
        }

        .card-description {
            color: #666;
            font-size: 14px;
        }

        .card-content {
            padding: 1.5rem;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-primary {
            background: #2e5bff;
            color: white;
        }

        .btn-primary:hover {
            background: #1a365d;
        }

        .btn-teal {
            background: #008080;
            color: white;
        }

        .btn-teal:hover {
            background: #4dc0b5;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 12px;
        }

        /* Tables */
        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #edf2f7;
        }

        .table th {
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
            background: #f7fafc;
        }

        .table td {
            font-size: 14px;
        }

        .font-medium {
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }

        .badge-secondary {
            background: #edf2f7;
            color: #4a5568;
        }

        .badge-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .badge-danger {
            background: #fed7d7;
            color: #c53030;
        }

        /* Forms */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }

        .input,
        .select,
        .textarea {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .input:focus,
        .select:focus,
        .textarea:focus {
            outline: none;
            border-color: #2e5bff;
            box-shadow: 0 0 0 3px rgba(46, 91, 255, 0.1);
        }

        .select {
            background: white;
            cursor: pointer;
        }

        .textarea {
            min-height: 80px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #feb2b2;
        }

        .alert-warning {
            background: #fef5e7;
            color: #744210;
            border: 1px solid #f6e05e;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #edf2f7;
            position: relative;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #1a365d;
            margin-bottom: 0.25rem;
        }

        .modal-description {
            color: #666;
            font-size: 14px;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        .modal-close:hover {
            background: #f7fafc;
        }

        .modal-body {
            padding: 1.5rem;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .tabs-list {
                grid-template-columns: 1fr;
                gap: 2px;
            }
            
            .card-header-content {
                flex-direction: column;
                align-items: stretch;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div>
                    <h1 class="header-title">Admin Dashboard</h1>
                    <p class="header-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></p>
                </div>
                <a href="../../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </header>

        <div class="main-content">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-content">
                        <div class="stat-icon bg-blue">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <p class="stat-label">Total Users</p>
                            <p class="stat-value"><?php echo count($all_users); ?></p>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-content">
                        <div class="stat-icon bg-teal">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div>
                            <p class="stat-label">Total Courses</p>
                            <p class="stat-value"><?php echo count($all_courses); ?></p>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-content">
                        <div class="stat-icon bg-teal-light">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div>
                            <p class="stat-label">Active Students</p>
                            <p class="stat-value"><?php echo isset($stats['student_count']) ? $stats['student_count'] : 0; ?></p>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-content">
                        <div class="stat-icon bg-blue">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div>
                            <p class="stat-label">Counselors</p>
                            <p class="stat-value"><?php echo isset($stats['counselor_count']) ? $stats['counselor_count'] : 0; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs-container">
                <div class="tabs-list">
                    <button class="tab-trigger active" onclick="switchTab('users')">User Management</button>
                    <button class="tab-trigger" onclick="switchTab('courses')">Course Management</button>
                    <button class="tab-trigger" onclick="switchTab('records')">Academic Records</button>
                    <button class="tab-trigger" onclick="switchTab('attendance')">Attendance</button>
                    <button class="tab-trigger" onclick="switchTab('appointments')">Appointments</button>
                    <button class="tab-trigger" onclick="switchTab('students')">Students</button>
                    <button class="tab-trigger" onclick="switchTab('complaints')">Complaints</button>
                </div>

                <!-- User Management Tab -->
                <div id="users-tab" class="tab-content active">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">User Management</h2>
                                    <p class="card-description">Manage students, counselors, and administrators</p>
                                </div>
                                <button class="btn btn-primary" onclick="openModal('add-user-modal')">
                                    <i class="fas fa-plus"></i>
                                    Add User
                                </button>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Type</th>
                                            <th>Department/Program</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_users as $user): ?>
                                            <tr>
                                                <td class="font-medium"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><span class="badge badge-secondary"><?php echo $user['user_type']; ?></span></td>
                                                <td><?php echo htmlspecialchars($user['department_program'] ?: 'N/A'); ?></td>
                                                <td><span class="badge badge-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>"><?php echo $user['status']; ?></span></td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['user_id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Management Tab -->
                <div id="courses-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">Course Management</h2>
                                    <p class="card-description">Manage courses and curriculum</p>
                                </div>
                                <button class="btn btn-teal" onclick="openModal('add-course-modal')">
                                    <i class="fas fa-plus"></i>
                                    Add Course
                                </button>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Course Code</th>
                                            <th>Course Name</th>
                                            <th>Credits</th>
                                            <th>Department</th>
                                            <th>Semester</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_courses as $course): ?>
                                            <tr>
                                                <td class="font-medium"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                                <td><?php echo $course['credits']; ?></td>
                                                <td><?php echo htmlspecialchars($course['department']); ?></td>
                                                <td><?php echo htmlspecialchars($course['semester_offered']); ?></td>
                                                <td><span class="badge badge-<?php echo $course['status'] == 'active' ? 'success' : 'danger'; ?>"><?php echo $course['status']; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Records Tab -->
                <div id="records-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">Academic Records</h2>
                                    <p class="card-description">Manage student academic records and grades</p>
                                </div>
                                <button class="btn btn-primary" onclick="openModal('add-record-modal')">
                                    <i class="fas fa-plus"></i>
                                    Add Record
                                </button>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Course</th>
                                            <th>Semester</th>
                                            <th>Year</th>
                                            <th>Credits</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($academic_records as $record): ?>
                                            <tr>
                                                <td class="font-medium"><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['course_code'] . ' - ' . $record['course_name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['semester']); ?></td>
                                                <td><?php echo $record['year']; ?></td>
                                                <td><?php echo $record['credits']; ?></td>
                                                <td><?php echo htmlspecialchars($record['grade'] ?: 'N/A'); ?></td>
                                                <td><span class="badge badge-<?php echo $record['status'] == 'completed' ? 'success' : 'secondary'; ?>"><?php echo $record['status']; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attendance Tab -->
                <div id="attendance-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">Attendance Management</h2>
                                    <p class="card-description">Monitor and manage student attendance</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Course</th>
                                            <th>Present</th>
                                            <th>Total Classes</th>
                                            <th>Percentage</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendance_data as $attendance): ?>
                                            <tr>
                                                <td class="font-medium"><?php echo htmlspecialchars($attendance['student']); ?></td>
                                                <td><?php echo htmlspecialchars($attendance['course']); ?></td>
                                                <td><?php echo $attendance['present']; ?></td>
                                                <td><?php echo $attendance['total']; ?></td>
                                                <td><?php echo $attendance['percentage']; ?>%</td>
                                                <td>
                                                    <span class="badge badge-<?php echo $attendance['percentage'] >= 75 ? 'success' : 'danger'; ?>">
                                                        <?php echo $attendance['percentage'] >= 75 ? 'Good' : 'Poor'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appointments Tab -->
                <div id="appointments-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">All Appointments</h2>
                                    <p class="card-description">View all appointments in the system</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Counselor</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($appointments as $appointment): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($appointment['student_first_name'] . ' ' . $appointment['student_last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['counselor_first_name'] . ' ' . $appointment['counselor_last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['appointment_time']); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['appointment_type']); ?></td>
                                                <td><span class="badge badge-<?php echo $appointment['status'] == 'completed' ? 'success' : ($appointment['status'] == 'scheduled' ? 'secondary' : 'danger'); ?>"><?php echo $appointment['status']; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($appointments)): ?>
                                            <tr><td colspan="6" style="text-align:center;">No appointments found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Tab -->
                <div id="students-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">All Students</h2>
                                    <p class="card-description">View all students in the system</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($students)): ?>
                                            <tr><td colspan="3" style="text-align:center;">No students found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Complaints Tab -->
                <div id="complaints-tab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-header-content">
                                <div>
                                    <h2 class="card-title">All Complaints</h2>
                                    <p class="card-description">View all complaints submitted by students</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Subject</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($complaints as $complaint): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($complaint['first_name'] . ' ' . $complaint['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($complaint['complaint_date']); ?></td>
                                                <td><?php echo htmlspecialchars($complaint['complaint_time']); ?></td>
                                                <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                                                <td><?php echo htmlspecialchars($complaint['description']); ?></td>
                                                <td><span class="badge badge-<?php 
                                                    echo $complaint['status'] == 'resolved' ? 'success' : ($complaint['status'] == 'pending' ? 'secondary' : 'danger'); 
                                                ?>"><?php echo $complaint['status']; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($complaints)): ?>
                                            <tr><td colspan="6" style="text-align:center;">No complaints found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="add-user-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New User</h3>
                <p class="modal-description">Create a new user account</p>
                <button class="modal-close" onclick="closeModal('add-user-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="input" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="input" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="input" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="input" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="input" required>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" class="input">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>User Type</label>
                        <select name="user_type" class="select" required onchange="toggleUserTypeFields(this.value)">
                            <option value="">Select user type</option>
                            <option value="student">Student</option>
                            <option value="counselor">Counselor</option>
                            <option value="administrator">Administrator</option>
                        </select>
                    </div>
                    
                    <!-- Student specific fields -->
                    <div id="student-fields" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Student Number</label>
                                <input type="text" name="student_number" class="input">
                            </div>
                            <div class="form-group">
                                <label>Program</label>
                                <input type="text" name="program" class="input">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Year of Study</label>
                            <select name="year_of_study" class="select">
                                <option value="">Select year</option>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Counselor specific fields -->
                    <div id="counselor-fields" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Employee ID</label>
                                <input type="text" name="employee_id" class="input">
                            </div>
                            <div class="form-group">
                                <label>Department</label>
                                <input type="text" name="department" class="input">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Specialization</label>
                                <input type="text" name="specialization" class="input">
                            </div>
                            <div class="form-group">
                                <label>Office Location</label>
                                <input type="text" name="office_location" class="input">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Administrator specific fields -->
                    <div id="admin-fields" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Employee ID</label>
                                <input type="text" name="employee_id" class="input">
                            </div>
                            <div class="form-group">
                                <label>Department</label>
                                <input type="text" name="department" class="input">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Access Level</label>
                            <select name="access_level" class="select">
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                                <option value="moderator">Moderator</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">Add User</button>
                        <button type="button" class="btn" onclick="closeModal('add-user-modal')" style="background: #e2e8f0; color: #4a5568;">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Course Modal -->
    <div id="add-course-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Course</h3>
                <p class="modal-description">Create a new course</p>
                <button class="modal-close" onclick="closeModal('add-course-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_course">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Course Code</label>
                            <input type="text" name="course_code" class="input" required>
                        </div>
                        <div class="form-group">
                            <label>Credits</label>
                            <input type="number" name="credits" class="input" min="1" max="6" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Course Name</label>
                        <input type="text" name="course_name" class="input" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="textarea"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Department</label>
                            <input type="text" name="department" class="input">
                        </div>
                        <div class="form-group">
                            <label>Semester Offered</label>
                            <select name="semester_offered" class="select">
                                <option value="">Select semester</option>
                                <option value="Fall">Fall</option>
                                <option value="Spring">Spring</option>
                                <option value="Summer">Summer</option>
                                <option value="All">All Semesters</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Prerequisites</label>
                        <textarea name="prerequisites" class="textarea" placeholder="List any prerequisite courses..."></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-teal">Add Course</button>
                        <button type="button" class="btn" onclick="closeModal('add-course-modal')" style="background: #e2e8f0; color: #4a5568;">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Academic Record Modal -->
    <div id="add-record-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add Academic Record</h3>
                <p class="modal-description">Add a new academic record for a student</p>
                <button class="modal-close" onclick="closeModal('add-record-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_academic_record">
                    
                    <div class="form-group">
                        <label>Student</label>
                        <select name="student_id" class="select" required>
                            <option value="">Select student</option>
                            <?php foreach ($students_for_records as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['student_number'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Course Code</label>
                            <input type="text" name="course_code" class="input" required>
                        </div>
                        <div class="form-group">
                            <label>Credits</label>
                            <input type="number" name="credits" class="input" min="1" max="6" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Course Name</label>
                        <input type="text" name="course_name" class="input" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Semester</label>
                            <select name="semester" class="select" required>
                                <option value="">Select semester</option>
                                <option value="Fall">Fall</option>
                                <option value="Spring">Spring</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Year</label>
                            <input type="number" name="year" class="input" min="2020" max="2030" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Grade</label>
                            <select name="grade" class="select">
                                <option value="">Select grade</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                                <option value="F">F</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Grade Points</label>
                            <input type="number" name="grade_points" class="input" min="0" max="4" step="0.1">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="select" required>
                            <option value="enrolled">Enrolled</option>
                            <option value="completed">Completed</option>
                            <option value="dropped">Dropped</option>
                            <option value="failed">Failed</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">Add Record</button>
                        <button type="button" class="btn" onclick="closeModal('add-record-modal')" style="background: #e2e8f0; color: #4a5568;">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all triggers
            document.querySelectorAll('.tab-trigger').forEach(trigger => {
                trigger.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked trigger
            event.target.classList.add('active');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function toggleUserTypeFields(userType) {
            // Hide all type-specific fields
            document.getElementById('student-fields').style.display = 'none';
            document.getElementById('counselor-fields').style.display = 'none';
            document.getElementById('admin-fields').style.display = 'none';
            
            // Show relevant fields
            if (userType === 'student') {
                document.getElementById('student-fields').style.display = 'block';
            } else if (userType === 'counselor') {
                document.getElementById('counselor-fields').style.display = 'block';
            } else if (userType === 'administrator') {
                document.getElementById('admin-fields').style.display = 'block';
            }
        }
        
        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>

