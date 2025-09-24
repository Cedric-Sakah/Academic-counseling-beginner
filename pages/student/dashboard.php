<?php
require_once '../../includes/config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';


requireLogin();
checkUserType('student');

$student_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Fetch student name from database
$pdo = new PDO("mysql:host=localhost;dbname=academic_counseling_system", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->prepare("SELECT username FROM users WHERE user_id = :id");
$stmt->execute(['id' => $student_id]); // key must match :id
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// Ensure we have a valid string
$student_name = isset($result['username']) && $result['username'] !== '' ? $result['username'] : 'Student';

// Safely output
echo htmlspecialchars($student_name);

// Fetch other student data
$file = getStudentProfile($db, $student_id);
$appointments = getStudentAppointments($db, $student_id, 5);
$academic_records = getStudentAcademicRecords($db, $student_id);
$counselors = getAllCounselors($db);
$notifications = getNotifications($db, $user_id, true);

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $profile_data = [
                    'first_name' => sanitizeInput($_POST['first_name']),
                    'last_name' => sanitizeInput($_POST['last_name']),
                    'phone' => sanitizeInput($_POST['phone'])
                ];
                
                $auth = new Auth($db);
                if ($auth->updateProfile($user_id, $profile_data)) {
                    $message = 'Profile updated successfully!';
                    $message_type = 'success';
                    // Update session data
                    $_SESSION['first_name'] = $profile_data['first_name'];
                    $_SESSION['last_name'] = $profile_data['last_name'];
                    $_SESSION['phone'] = $profile_data['phone'];
                } else {
                    $message = 'Failed to update profile.';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Calculate GPA if academic records exist
$current_gpa = 0;
$total_credits = 0;
$total_grade_points = 0;

foreach ($academic_records as $record) {
    if ($record['grade_points'] && $record['credits']) {
        $total_grade_points += $record['grade_points'] * $record['credits'];
        $total_credits += $record['credits'];
    }
}

if ($total_credits > 0) {
    $current_gpa = round($total_grade_points / $total_credits, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - Academic Counseling System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
.grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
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

/* Profile Card Styling */
.profile-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    padding: 24px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.profile-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
}

.profile-header {
    border-bottom: 1px solid var(--gray-200);
    padding-bottom: 16px;
    margin-bottom: 20px;
}

.profile-title {
    font-size: 22px;
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 4px;
}

.profile-subtitle {
    color: var(--gray-600);
    font-size: 15px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.info-item {
    margin-bottom: 16px;
}

.info-label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: var(--gray-600);
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.attendance-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.attendance-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    text-align: center;
}

.attendance-value {
    font-size: 32px;
    font-weight: 700;
    margin: 10px 0;
}

.attendance-label {
    color: var(--gray-600);
    font-size: 14px;
}

.progress-bar {
    height: 8px;
    background: var(--gray-200);
    border-radius: 4px;
    overflow: hidden;
    margin: 12px 0;
}

.progress-fill {
    height: 100%;
    border-radius: 4px;
}

.progress-good {
    background: var(--success);
}

.progress-warning {
    background: var(--warning);
}

.progress-danger {
    background: var(--danger);
}

.course-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 16px;
}

.course-table th, .course-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--gray-200);
}

.course-table th {
    background: var(--gray-100);
    font-weight: 600;
}

.grade-badge {
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.grade-a {
    background: rgba(39, 174, 96, 0.15);
    color: var(--success);
}

.grade-b {
    background: rgba(41, 128, 185, 0.15);
    color: #2980b9;
}

.grade-c {
    background: rgba(243, 156, 18, 0.15);
    color: var(--warning);
}

.grade-d {
    background: rgba(231, 76, 60, 0.15);
    color: var(--danger);
}

.complaint-status {
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-open {
    background: rgba(41, 128, 185, 0.15);
    color: #2980b9;
}

.status-in-progress {
    background: rgba(243, 156, 18, 0.15);
    color: var(--warning);
}

.status-resolved {
    background: rgba(39, 174, 96, 0.15);
    color: var(--success);
}

.status-closed {
    background: rgba(149, 165, 166, 0.15);
    color: #95a5a6;
}

.appointment-status {
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-scheduled {
    background: rgba(41, 128, 185, 0.15);
    color: #2980b9;
}

.status-confirmed {
    background: rgba(39, 174, 96, 0.15);
    color: var(--success);
}

.status-cancelled {
    background: rgba(149, 165, 166, 0.15);
    color: #95a5a6;
}

.status-completed {
    background: rgba(142, 68, 173, 0.15);
    color: #8e44ad;
}

.chart-container {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    margin-bottom: 24px;
    height: 300px;
}

.semester-selector {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}

.semester-btn {
    padding: 8px 16px;
    border-radius: 20px;
    background: var(--gray-100);
    border: none;
    cursor: pointer;
    font-weight: 500;
}

.semester-btn.active {
    background: var(--primary);
    color: white;
}

.info-value {
    font-size: 16px;
    color: var(--gray-800);
    font-weight: 500;
    padding: 8px 12px;
    background: var(--gray-100);
    border-radius: 6px;
    border-left: 3px solid var(--primary);
}

.name-display {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
}

.name-item {
    flex: 1;
}

.name-value {
    font-size: 18px;
    font-weight: 600;
    color: var(--primary-dark);
    padding: 12px;
    background: rgba(46, 91, 255, 0.05);
    border-radius: 8px;
    text-align: center;
}

/* Layout */
.grid-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
}

@media (min-width: 1024px) {
    .grid-container {
        grid-template-columns: 1fr 1fr;
    }
}

/* Tabs styling for consistency */
.tabs-content {
    display: none;
}

.tabs-content.active {
    display: block;
}

/* Icons for personal info */
.info-item {
    position: relative;
}

.info-item::before {
    content: "";
    position: absolute;
    left: -8px;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 0;
    background: var(--primary);
    border-radius: 2px;
    transition: height 0.3s ease;
}

.info-item:hover::before {
    height: 70%;
}

.profile-icon-container {
    background: white; 
    border-radius: 12px; 
    padding: 24px; 
    display: flex; 
    flex-direction: column; 
    justify-content: center; 
    align-items: center;
    height: 100%;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.profile-icon-circle {
    width: 80px; 
    height: 80px; 
    background: var(--gray-100); 
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    margin-bottom: 20px;
}

.profile-icon {
    font-size: 36px; 
    color: var(--primary);
}

.profile-icon-title {
    color: var(--primary-dark); 
    margin-bottom: 12px;
}

.profile-icon-text {
    color: var(--gray-600); 
    text-align: center;
}

.bg-primary { background-color: var(--primary); }
.bg-secondary { background-color: var(--secondary); }
.bg-secondary-light { background-color: var(--secondary-light); }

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
    grid-template-columns: repeat(5, 1fr);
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

.badge-info {
    background-color: rgba(41, 128, 185, 0.1);
    color: #2980b9;
    border: 1px solid rgba(41, 128, 185, 0.3);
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
    max-width: 32rem;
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

/* Complaint Details */
.complaint-details {
    background: var(--gray-100);
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
}

.complaint-detail-item {
    margin-bottom: 12px;
}

.complaint-detail-label {
    font-weight: 600;
    color: var(--gray-700);
    margin-bottom: 4px;
}

.complaint-detail-value {
    color: var(--gray-800);
}

/* Update Profile Form */
.update-profile-form {
    background: var(--gray-100);
    border-radius: 8px;
    padding: 20px;
    margin-top: 20px;
}

/* Update Confirmation Modal */
.update-confirm-modal {
    text-align: center;
}

.update-confirm-icon {
    font-size: 48px;
    color: var(--primary);
    margin-bottom: 16px;
}

.update-confirm-text {
    font-size: 18px;
    margin-bottom: 24px;
    color: var(--gray-700);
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
    
    .attendance-summary {
        grid-template-columns: 1fr;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .name-display {
        flex-direction: column;
    }
}
      * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
            background-color: #f5f5f5;
            min-height: 100vh;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .dashboard-header h1 {
            color: #333;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .welcome-message {
            color: #666;
            font-size: 1.2rem;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-button {
            display: flex;
            align-items: center;
            padding: 25px;
            background: white;
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: left;
            min-height: 120px;
            text-decoration: none;
            color: inherit;
        }

        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }

        .appointment-button {
            border-left: 5px solid #007bff;
        }

        .appointment-button:hover {
            background-color: #f8f9ff;
        }

        .complaint-button {
            border-left: 5px solid #dc3545;
        }

        .complaint-button:hover {
            background-color: #fff8f8;
        }

        .button-icon {
            font-size: 3rem;
            margin-right: 20px;
            flex-shrink: 0;
        }

        .button-content h3 {
            margin: 0 0 8px 0;
            font-size: 1.3rem;
            color: #333;
        }

        .button-content p {
            margin: 0;
            color: #666;
            font-size: 1rem;
            line-height: 1.4;
        }

        .dashboard-info {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .dashboard-info h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 1.2rem;
        }

        .dashboard-info p {
            margin: 0;
            color: #666;
            line-height: 1.6;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }
            
            .dashboard-header h1 {
                font-size: 2rem;
            }
            
            .welcome-message {
                font-size: 1rem;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
            
            .action-button {
                padding: 20px;
                min-height: 100px;
            }
            
            .button-icon {
                font-size: 2.5rem;
                margin-right: 15px;
            }
        }

        @media (max-width: 480px) {
            .action-button {
                flex-direction: column;
                text-align: center;
                padding: 20px 15px;
            }
            
            .button-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
        }
</style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-content">
            <div>
                <h1 class="header-title">Student Portal</h1>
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
            <!-- GPA Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Current GPA</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $current_gpa ?: 'N/A'; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Credits Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-secondary">
                        <i class="fas fa-book"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Credits</p>
                        <p class="text-24px font-bold text-primary-dark"><?php echo $total_credits; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Appointments Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-secondary-light">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Appointments</p>
                        <p class="text-24px font-bold text-primary-dark">View</p>
                    </div>
                </div>
            </div>
            
            <!-- Complaints Card -->
            <div class="card">
                <div class="card-content flex items-center gap-4">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-comment"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Complaints</p>
                        <p class="text-24px font-bold text-primary-dark">View</p>
                    </div>
                </div>
            </div>
        </div>


            <div class="action-buttons">
                <a href="appointment.php" class="action-button appointment-button">
                    <div class="button-icon">📅</div>
                    <div class="button-content">
                        <h3>Schedule Appointment</h3>
                        <p>Book a session with a counselor</p>
                    </div>
                </a>

                <a href="complaint.php" class="action-button complaint-button">
                    <div class="button-icon">📝</div>
                    <div class="button-content">
                        <h3>Submit Complaint</h3>
                        <p>Report an issue or concern</p>
                    </div>
                </a>
            </div>

            <div class="dashboard-info">
                <h3>Quick Actions</h3>
                <p>Use the buttons above to quickly schedule appointments or submit complaints. Your requests will be processed promptly by our administrative team.</p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tabs-list">
                <button class="tabs-trigger active" onclick="switchTab('profile')">Profile</button>
                <button class="tabs-trigger" onclick="switchTab('attendance')">Attendance</button>
                <button class="tabs-trigger" onclick="switchTab('academic')">Academic Reports</button>
            </div>
            
            <!-- Profile Tab -->
            <div id="profile-tab" class="tabs-content active">
                <div class="grid-container">
                    <div class="profile-card">
                        <div class="profile-header">
                            <h2 class="profile-title">Personal Information</h2>
                            <p class="profile-subtitle">Your academic profile and details</p>
                        </div>

                        <div class="name-display">
                            <div class="name-item">
                                <div class="info-label">First Name</div>
                                <div class="name-value"><?php echo htmlspecialchars($_SESSION['first_name']); ?></div>
                            </div>
                            <div class="name-item">
                                <div class="info-label">Last Name</div>
                                <div class="name-value"><?php echo htmlspecialchars($_SESSION['last_name']); ?></div>
                            </div>
                        </div>

                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <div class="info-value"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Phone</span>
                                <div class="info-value">
                                    <?php echo isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : 'N/A'; ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Student ID</span>
                                <div class="info-value"><?php echo htmlspecialchars($student_id ?? ''); ?></div>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Current GPA</span>
                                <div class="info-value" style="color: var(--primary); font-weight: 600;"><?php echo $current_gpa ?: 'N/A'; ?></div>
                            </div>
                        </div>

                        <!-- Update Profile Form -->
                        <div class="update-profile-form">
                            <h3 class="font-bold text-primary-dark mb-4">Update Profile Information</h3>
                            <form method="POST" id="update-profile-form">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="form-group">
                                    <label>First Name</label>
                                    <input type="text" name="first_name" class="input" value="<?php echo htmlspecialchars($_SESSION['first_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Last Name</label>
                                    <input type="text" name="last_name" class="input" value="<?php echo htmlspecialchars($_SESSION['last_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" class="input" value="<?php echo isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : ''; ?>">
                                </div>
                                <button type="button" onclick="confirmUpdate()" class="btn btn-primary">Update Profile</button>
                            </form>
                        </div>
                    </div>

                    <div class="profile-icon-container">
                        <div class="profile-icon-circle">
                            <i class="fas fa-user-graduate profile-icon"></i>
                        </div>
                        <h3 class="profile-icon-title">Student Profile</h3>
                        <p class="profile-icon-text">This section contains your personal and academic information. Keep your details updated for better service.</p>
                    </div>
                </div>
            </div>

            <!-- Attendance Tab -->
            <div id="attendance-tab" class="tabs-content">
                <div class="card mb-6">
                    <div class="card-content">
                        <h2 class="text-24px font-bold text-primary-dark mb-4">Attendance Overview</h2>
                        
                        <div class="attendance-summary">
                            <div class="attendance-card">
                                <div class="attendance-value">87%</div>
                                <div class="attendance-label">Overall Attendance</div>
                                <div class="progress-bar">
                                    <div class="progress-fill progress-good" style="width: 87%"></div>
                                </div>
                                <div class="text-sm text-gray-600">Good standing</div>
                            </div>
                            
                            <div class="attendance-card">
                                <div class="attendance-value">4</div>
                                <div class="attendance-label">Absences This Semester</div>
                                <div class="progress-bar">
                                    <div class="progress-fill progress-warning" style="width: 20%"></div>
                                </div>
                                <div class="text-sm text-gray-600">2 warnings</div>
                            </div>
                            
                            <div class="attendance-card">
                                <div class="attendance-value">92%</div>
                                <div class="attendance-label">Last Month Attendance</div>
                                <div class="progress-bar">
                                    <div class="progress-fill progress-good" style="width: 92%"></div>
                                </div>
                                <div class="text-sm text-gray-600">Improved</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Academic Tab -->
            <div id="academic-tab" class="tabs-content">
                <div class="card mb-6">
                    <div class="card-content">
                        <h2 class="text-24px font-bold text-primary-dark mb-4">Academic Performance</h2>
                        <div class="grid grid-cols-3 gap-6 mb-6">
                            <div class="attendance-card">
                                <div class="attendance-value"><?php echo $current_gpa ?: 'N/A'; ?></div>
                                <div class="attendance-label">Current GPA</div>
                                <div class="text-sm text-gray-600">On 4.0 scale</div>
                            </div>
                            <div class="attendance-card">
                                <div class="attendance-value"><?php echo $total_credits; ?></div>
                                <div class="attendance-label">Total Credits</div>
                                <div class="text-sm text-gray-600">120 required for graduation</div>
                            </div>
                            <div class="attendance-card">
                                <div class="attendance-value">12</div>
                                <div class="attendance-label">Courses Completed</div>
                                <div class="text-sm text-gray-600">8 core, 4 elective</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <script>
        
function openModal(id) {
  document.getElementById(id).classList.remove('hidden');
}

function closeModal(id) {
  document.getElementById(id).classList.add('hidden');
}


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
            
            // Update URL without reloading page
            history.replaceState(null, null, '?tab=' + tabName);
            
            // Initialize charts if needed
            if (tabName === 'attendance') {
                initAttendanceChart();
            } else if (tabName === 'academic') {
                initGPAChart();
            }
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('open');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('open');
        }
        
        function viewComplaint(complaintId) {
            window.location.href = '?tab=complaints&view_complaint=' + complaintId;
        }
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('open');
                }
            });
        });
        
        // Initialize charts
        function initAttendanceChart() {
            const ctx = document.getElementById('attendanceChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6', 'Week 7'],
                    datasets: [{
                        label: 'Attendance Percentage',
                        data: [85, 82, 90, 88, 92, 95, 87],
                        borderColor: '#2E5BFF',
                        backgroundColor: 'rgba(46, 91, 255, 0.1)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 70,
                            max: 100
                        }
                    }
                }
            });
        }
        
        function initGPAChart() {
            const ctx = document.getElementById('gpaChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Fall 2021', 'Spring 2022', 'Fall 2022', 'Spring 2023', 'Fall 2023'],
                    datasets: [{
                        label: 'GPA',
                        data: [3.2, 3.4, 3.1, 3.5, 3.7],
                        backgroundColor: '#008080'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 2.0,
                            max: 4.0
                        }
                    }
                }
            });
        }
        
        // Check URL for tab parameter on page load
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            const viewComplaint = urlParams.get('view_complaint');
            
            if (tab) {
                switchTab(tab);
            }
            
            if (viewComplaint) {
                // This will be handled by PHP
            }
        });
        
        // Update confirmation functionality
        function confirmUpdate() {
            openModal('update-confirm-modal');
        }
        
        document.getElementById('confirm-update-btn').addEventListener('click', function() {
            document.getElementById('update-profile-form').submit();
        });
    </script>
</body>
</html>