<?php
require_once '../../includes/config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

// Check if user is logged in and is a counselor
requireLogin();
checkUserType('counselor');

$counselor_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Fetch counselor profile
$counselor_profile = getCounselorProfile($db, $counselor_id);
if (!$counselor_profile || !is_array($counselor_profile)) {
    $counselor_profile = [
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => '',
        'department' => '',
        'specialization' => '',
        'office_location' => '',
        'office_hours' => '',
        'profile_picture' => ''
    ];
}

// Fetch all appointments in the database, including student and counselor info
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

// Fetch all students in the users table (user_type = 'student')
try {
    $students_query = "
        SELECT user_id, first_name, last_name, email, phone
        FROM users
        WHERE user_type = 'student'
        ORDER BY first_name
    ";
    $students_stmt = $db->prepare($students_query);
    $students_stmt->execute();
    $students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
}

// Notifications
$notifications = getNotifications($db, $user_id, true);
if (!$notifications || !is_array($notifications)) {
    $notifications = [];
}

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_appointment_status':
                $appointment_id = intval($_POST['appointment_id']);
                $status = sanitizeInput($_POST['status']);
                
                try {
                    $query = "UPDATE appointments SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE appointment_id = :appointment_id AND counselor_id = :counselor_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':status', $status);
                    $stmt->bindParam(':appointment_id', $appointment_id);
                    $stmt->bindParam(':counselor_id', $counselor_id);
                    
                    if ($stmt->execute()) {
                        $message = 'Appointment status updated successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to update appointment status.';
                        $message_type = 'error';
                    }
                } catch (PDOException $e) {
                    $message = 'Failed to update appointment status.';
                    $message_type = 'error';
                }
                break;
                
            case 'update_profile':
                $profile_data = [
                    'first_name' => sanitizeInput($_POST['first_name']),
                    'last_name' => sanitizeInput($_POST['last_name']),
                    'phone' => sanitizeInput($_POST['phone'])
                ];
                
                $auth = new Auth($db);
                if ($auth->updateProfile($user_id, $profile_data)) {
                    // Update counselor-specific data - FIXED: Store sanitized values in variables first
                    try {
                        $department = sanitizeInput($_POST['department']);
                        $specialization = sanitizeInput($_POST['specialization']);
                        $office_location = sanitizeInput($_POST['office_location']);
                        $office_hours = sanitizeInput($_POST['office_hours']);
                        
                        $counselor_query = "UPDATE counselors SET department = :department, specialization = :specialization, 
                                          office_location = :office_location, office_hours = :office_hours 
                                          WHERE counselor_id = :counselor_id";
                        $counselor_stmt = $db->prepare($counselor_query);
                        $counselor_stmt->bindParam(':department', $department);
                        $counselor_stmt->bindParam(':specialization', $specialization);
                        $counselor_stmt->bindParam(':office_location', $office_location);
                        $counselor_stmt->bindParam(':office_hours', $office_hours);
                        $counselor_stmt->bindParam(':counselor_id', $counselor_id);
                        $counselor_stmt->execute();
                        
                        $message = 'Profile updated successfully!';
                        $message_type = 'success';
                        
                        // Update session data
                        $_SESSION['first_name'] = $profile_data['first_name'];
                        $_SESSION['last_name'] = $profile_data['last_name'];
                        
                        // Update local profile data
                        $counselor_profile['first_name'] = $profile_data['first_name'];
                        $counselor_profile['last_name'] = $profile_data['last_name'];
                        $counselor_profile['phone'] = $profile_data['phone'];
                        $counselor_profile['department'] = $department;
                        $counselor_profile['specialization'] = $specialization;
                        $counselor_profile['office_location'] = $office_location;
                        $counselor_profile['office_hours'] = $office_hours;
                    } catch (PDOException $e) {
                        $message = 'Profile partially updated.';
                        $message_type = 'warning';
                    }
                } else {
                    $message = 'Failed to update profile.';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get today's appointments
$today_appointments = getCounselorAppointments($db, $counselor_id, date('Y-m-d'));
if (!$today_appointments || !is_array($today_appointments)) {
    $today_appointments = [];
}

// Calculate statistics safely
$total_students = is_array($students) ? count($students) : 0;
$total_appointments = is_array($appointments) ? count($appointments) : 0;

$pending_appointments = 0;
$completed_appointments = 0;
if (is_array($appointments)) {
    $pending_appointments = count(array_filter($appointments, function($apt) { 
        return isset($apt['status']) && $apt['status'] == 'scheduled'; 
    }));
    $completed_appointments = count(array_filter($appointments, function($apt) { 
        return isset($apt['status']) && $apt['status'] == 'completed'; 
    }));
}

// Calculate average GPA of counselor's students
$total_gpa = 0;
$gpa_count = 0;
if (is_array($students)) {
    foreach ($students as $student) {
        if (isset($student['gpa']) && $student['gpa']) {
            $total_gpa += $student['gpa'];
            $gpa_count++;
        }
    }
}
$avg_gpa = $gpa_count > 0 ? round($total_gpa / $gpa_count, 2) : 0;

// Fetch all complaints (replace session notes)
$complaints = [];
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counselor Dashboard - Academic Counseling System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2E5BFF;
            --primary-dark: #1A365D;
            --secondary: #008080;
            --secondary-light: #4DC0B5;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
            --gray-100: #F5F7FA;
            --gray-200: #EDF2F7;
            --gray-300: #E2E8F0;
            --gray-400: #CBD5E0;
            --gray-500: #A0AEC0;
            --gray-600: #718096;
            --gray-700: #4A5568;
            --gray-800: #2D3748;
            --gray-900: #1A202C;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--gray-100);
            color: var(--gray-800);
            line-height: 1.6;
        }
        
        /* Header */
        header {
            background-color: white;
            border-bottom: 1px solid var(--gray-200);
            padding: 1.5rem;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title {
            font-size: 1.75rem;
            font-weight: bold;
            color: var(--primary-dark);
        }
        
        .header-subtitle {
            font-size: 1rem;
            color: var(--gray-600);
        }
        
        /* Utility Classes */
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 0.5rem; }
        .gap-4 { gap: 1rem; }
        .gap-6 { gap: 1.5rem; }
        .grid { display: grid; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .mb-2 { margin-bottom: 0.5rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .mb-8 { margin-bottom: 2rem; }
        .p-6 { padding: 1.5rem; }
        .w-full { width: 100%; }
        .text-sm { font-size: 0.875rem; }
        .text-24px { font-size: 1.5rem; }
        .font-bold { font-weight: 700; }
        .text-gray-600 { color: var(--gray-600); }
        .text-primary-dark { color: var(--primary-dark); }
        .bg-white { background-color: white; }
        .rounded-lg { border-radius: 0.5rem; }
        
        /* Cards */
        .card {
            background-color: white;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .card-content {
            padding: 1.5rem;
        }
        
        /* Stats Cards */
        .stat-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
        }
        
        .bg-primary { background-color: var(--primary); }
        .bg-secondary { background-color: var(--secondary); }
        .bg-secondary-light { background-color: var(--secondary-light); }
        .bg-warning { background-color: var(--warning); }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: var(--secondary-light);
        }
        
        .btn-outline {
            background-color: transparent;
            border-color: var(--gray-300);
            color: var(--gray-700);
        }
        
        .btn-outline:hover {
            background-color: var(--gray-100);
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            flex-direction: column;
        }
        
        .tabs-list {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            background: white;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .tabs-trigger {
            padding: 0.75rem 1rem;
            font-weight: 500;
            color: var(--gray-600);
            border-bottom: 2px solid transparent;
            cursor: pointer;
            transition: all 0.2s;
            background: none;
            border: none;
            border-radius: 0.5rem;
        }
        
        .tabs-trigger.active {
            color: var(--primary);
            background-color: var(--gray-100);
        }
        
        .tabs-content {
            display: none;
        }
        
        .tabs-content.active {
            display: block;
        }
        
        /* Forms */
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--gray-700);
        }
        
        .input, .textarea, .select {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: 0.375rem;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        
        .input:focus, .textarea:focus, .select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .table th {
            background-color: var(--gray-100);
            font-weight: 600;
            color: var(--gray-700);
        }
        
        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-success {
            background-color: rgba(39, 174, 96, 0.1);
            color: var(--success);
            border: 1px solid rgba(39, 174, 96, 0.3);
        }
        
        .badge-warning {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning);
            border: 1px solid rgba(243, 156, 18, 0.3);
        }
        
        .badge-danger {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.3);
        }
        
        .badge-default {
            background-color: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: rgba(39, 174, 96, 0.1);
            color: var(--success);
            border: 1px solid rgba(39, 174, 96, 0.3);
        }
        
        .alert-error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.3);
        }
        
        .alert-warning {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning);
            border: 1px solid rgba(243, 156, 18, 0.3);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 50;
            align-items: center;
            justify-content: center;
        }
        
        .modal.open {
            display: flex;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 0.5rem;
            width: 100%;
            max-width: 42rem;
            max-height: 90vh;
            overflow-y: auto;
            padding: 1.5rem;
            margin: 1rem;
        }
        
        .modal-header {
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .grid-cols-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            
            .tabs-list {
                grid-template-columns: 1fr;
            }
            
            .p-6 {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-content">
            <div>
                <h1 class="header-title">Counselor Dashboard</h1>
                <p class="header-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></p>
            </div>
            <a href="../../logout.php" class="btn btn-outline flex items-center gap-2">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </header>

    <div class="p-6">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-4 gap-6 mb-8">
            <!-- Students Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">My Students</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $total_students; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Appointments Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-secondary">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Appointments</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $total_appointments; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Pending Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Pending</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $pending_appointments; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Average GPA Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-secondary-light">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Avg GPA</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $avg_gpa ?: 'N/A'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tabs-list">
                <button class="tabs-trigger active" onclick="switchTab('appointments')">Appointments</button>
                <button class="tabs-trigger" onclick="switchTab('students')">My Students</button>
                <button class="tabs-trigger" onclick="switchTab('sessions')">Complaints</button>
                <button class="tabs-trigger" onclick="switchTab('profile')">Profile</button>
            </div>
            
            <!-- Appointments Tab -->
            <div id="appointments-tab" class="tabs-content active">
                <div class="grid grid-cols-1 gap-6">
                    <div class="card">
                        <div class="card-content">
                            <h2 class="text-24px font-bold text-primary-dark mb-4">My Appointments</h2>
                            
                            <?php if (!empty($appointments)): ?>
                                <div style="overflow-x: auto;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Student</th>
                                                <th>Type</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($appointments as $appointment): ?>
                                                <tr>
                                                    <td><?php echo isset($appointment['appointment_date']) ? formatDate($appointment['appointment_date']) : 'N/A'; ?></td>
                                                    <td><?php echo isset($appointment['appointment_time']) ? date('g:i A', strtotime($appointment['appointment_time'])) : 'N/A'; ?></td>
                                                    <td><?php echo htmlspecialchars($appointment['student_first_name'] . ' ' . $appointment['student_last_name']); ?></td>
                                                    <td><?php echo isset($appointment['appointment_type']) ? ucfirst(str_replace('_', ' ', $appointment['appointment_type'])) : 'N/A'; ?></td>
                                                    <td>
                                                        <span class="badge badge-<?php echo isset($appointment['status']) ? ($appointment['status'] == 'completed' ? 'success' : ($appointment['status'] == 'scheduled' ? 'warning' : 'danger')) : 'default'; ?>">
                                                            <?php echo isset($appointment['status']) ? ucfirst($appointment['status']) : 'N/A'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="flex gap-2">
                                                            <button onclick="updateAppointmentStatus(<?php echo isset($appointment['appointment_id']) ? $appointment['appointment_id'] : 0; ?>, 'confirmed')" class="btn btn-sm btn-secondary">Confirm</button>
                                                            <button onclick="openSessionModal(<?php echo isset($appointment['appointment_id']) ? $appointment['appointment_id'] : 0; ?>)" class="btn btn-sm btn-primary">Notes</button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-600">No appointments found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students Tab -->
            <div id="students-tab" class="tabs-content">
                <div class="card">
                    <div class="card-content">
                        <h2 class="text-24px font-bold text-primary-dark mb-4">My Students</h2>
                        
                        <?php if (!empty($students)): ?>
                            <div style="overflow-x: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Student Number</th>
                                            <th>Program</th>
                                            <th>Year</th>
                                            <th>GPA</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((isset($student['first_name']) ? $student['first_name'] : '') . ' ' . (isset($student['last_name']) ? $student['last_name'] : '')); ?></td>
                                                <td><?php echo isset($student['student_number']) ? htmlspecialchars($student['student_number']) : 'N/A'; ?></td>
                                                <td><?php echo isset($student['program']) ? htmlspecialchars($student['program']) : 'N/A'; ?></td>
                                                <td><?php echo isset($student['year_of_study']) ? $student['year_of_study'] : 'N/A'; ?></td>
                                                <td><?php echo isset($student['gpa']) ? $student['gpa'] : 'N/A'; ?></td>
                                                <td>
                                                    <span class="badge badge-<?php echo isset($student['academic_status']) ? ($student['academic_status'] == 'active' ? 'success' : 'warning') : 'default'; ?>">
                                                        <?php echo isset($student['academic_status']) ? ucfirst($student['academic_status']) : 'N/A'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600">No students assigned yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Complaints Tab (replaces Session Notes Tab) -->
            <div id="sessions-tab" class="tabs-content">
                <div class="card">
                    <div class="card-content">
                        <h2 class="text-24px font-bold text-primary-dark mb-4">Student Complaints</h2>
                        <?php if (!empty($complaints)): ?>
                            <div class="grid grid-cols-1 gap-4">
                                <?php foreach ($complaints as $complaint): ?>
                                    <div class="card" style="background: #f8faff;">
                                        <div class="card-content">
                                            <div class="flex justify-between items-start mb-2">
                                                <h3 class="font-bold text-primary-dark">
                                                    <?php echo htmlspecialchars($complaint['first_name'] . ' ' . $complaint['last_name']); ?>
                                                </h3>
                                                <span class="text-sm text-gray-600">
                                                    <?php echo isset($complaint['complaint_date']) ? formatDate($complaint['complaint_date']) : 'N/A'; ?>
                                                    <?php echo isset($complaint['complaint_time']) ? date('g:i A', strtotime($complaint['complaint_time'])) : ''; ?>
                                                </span>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Subject:</strong>
                                                <p class="text-gray-700"><?php echo isset($complaint['subject']) ? htmlspecialchars($complaint['subject']) : 'No subject'; ?></p>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Description:</strong>
                                                <p class="text-gray-700"><?php echo isset($complaint['description']) ? nl2br(htmlspecialchars($complaint['description'])) : 'No description'; ?></p>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Status:</strong>
                                                <span class="badge badge-<?php 
                                                    if (isset($complaint['status'])) {
                                                        echo $complaint['status'] == 'resolved' ? 'success' : ($complaint['status'] == 'pending' ? 'warning' : 'danger');
                                                    } else {
                                                        echo 'default';
                                                    }
                                                ?>">
                                                    <?php echo isset($complaint['status']) ? ucfirst($complaint['status']) : 'N/A'; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600">No complaints found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Profile Tab -->
            <div id="profile-tab" class="tabs-content">
                <div class="card">
                    <div class="card-content">
                        <h2 class="text-24px font-bold text-primary-dark mb-4">My Profile</h2>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="form-group">
                                    <label>First Name</label>
                                    <input type="text" name="first_name" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['first_name']) ? $counselor_profile['first_name'] : ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Last Name</label>
                                    <input type="text" name="last_name" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['last_name']) ? $counselor_profile['last_name'] : ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['email']) ? $counselor_profile['email'] : ''); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="text" name="phone" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['phone']) ? $counselor_profile['phone'] : ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Department</label>
                                    <input type="text" name="department" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['department']) ? $counselor_profile['department'] : ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Specialization</label>
                                    <input type="text" name="specialization" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['specialization']) ? $counselor_profile['specialization'] : ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Office Location</label>
                                    <input type="text" name="office_location" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['office_location']) ? $counselor_profile['office_location'] : ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Office Hours</label>
                                    <input type="text" name="office_hours" class="input" value="<?php echo htmlspecialchars(isset($counselor_profile['office_hours']) ? $counselor_profile['office_hours'] : ''); ?>" placeholder="e.g., Mon-Fri 9AM-5PM">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Session Notes Modal -->
    <div id="session-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add Session Notes</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_session_notes">
                <input type="hidden" name="appointment_id" id="session-appointment-id">
                
                <div class="form-group">
                    <label>Session Notes</label>
                    <textarea name="session_notes" class="textarea" required placeholder="Describe what was discussed during the session..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Recommendations</label>
                    <textarea name="recommendations" class="textarea" placeholder="Any recommendations or action items for the student..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="follow_up_required" id="follow-up-checkbox" onchange="toggleFollowUpDate()">
                        Follow-up Required
                    </label>
                </div>
                
                <div class="form-group" id="follow-up-date-group" style="display: none;">
                    <label>Follow-up Date</label>
                    <input type="date" name="follow_up_date" class="input" min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Notes</button>
                    <button type="button" onclick="closeModal('session-modal')" class="btn btn-outline">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tabs-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all triggers
            document.querySelectorAll('.tabs-trigger').forEach(trigger => {
                trigger.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked trigger
            event.target.classList.add('active');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('open');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('open');
        }
        
        function openSessionModal(appointmentId) {
            document.getElementById('session-appointment-id').value = appointmentId;
            openModal('session-modal');
        }
        
        function updateAppointmentStatus(appointmentId, status) {
            if (confirm('Are you sure you want to update the status of this appointment?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_appointment_status">
                    <input type="hidden" name="appointment_id" value="${appointmentId}">
                    <input type="hidden" name="status" value="${status}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleFollowUpDate() {
            const checkbox = document.getElementById('follow-up-checkbox');
            const dateGroup = document.getElementById('follow-up-date-group');
            
            if (checkbox.checked) {
                dateGroup.style.display = 'block';
            } else {
                dateGroup.style.display = 'none';
            }
        }
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('open');
                }
            });
        });
    </script>
</body>
</html>