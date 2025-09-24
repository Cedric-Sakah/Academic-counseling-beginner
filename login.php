<?php
require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// If user is already logged in, redirect to their dashboard
if (isLoggedIn()) {
    $user_type = getUserType();
    switch($user_type) {
        case 'student':
            redirect('/pages/student/dashboard.php');
            break;
        case 'counselor':
            redirect('/pages/counselor/dashboard.php');
            break;
        case 'administrator':
            redirect('/pages/admin/dashboard.php');
            break;
    }
}

$error_message = '';
$success_message = '';
$selected_type = isset($_GET['type']) ? $_GET['type'] : '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $user_type = sanitizeInput($_POST['user_type']);
    
    if (empty($email) || empty($password) || empty($user_type)) {
        $error_message = 'All fields are required.';
    } else {
        $auth = new Auth($db);
        if ($auth->login($email, $password, $user_type)) {
            // Redirect to dashboard based on user type
            switch($user_type) {
                case 'student':
                    redirect('pages/student/dashboard.php');
                    break;
                case 'counselor':
                    redirect('pages/counselor/dashboard.php');
                    break;
                case 'administrator':
                    redirect('pages/admin/dashboard.php');
            }
        } else {
            $error_message = 'Invalid credentials or user type.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Academic Counseling System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 600px;
        }
        
        .login-left {
            background: linear-gradient(135deg, #1a73e8 0%, #4285f4 100%);
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
        }
        
        .login-left i {
            font-size: 4rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .login-left h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .login-left p {
            font-size: 1.1rem;
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .login-right {
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 2rem;
            transition: color 0.3s ease;
        }
        
        .back-link:hover {
            color: #1a73e8;
        }
        
        .login-header {
            margin-bottom: 2rem;
        }
        
        .login-header h1 {
            font-size: 2rem;
            color: #1a365d;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        
        .login-header p {
            color: #666;
            font-size: 1rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 500;
        }
        
        .alert-error {
            background: #fee;
            color: #c53030;
            border: 1px solid #fed7d7;
        }
        
        .alert-success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #c6f6d5;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
            background: white;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }
        
        .form-control:hover {
            border-color: #d1d5db;
        }
        
        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1em;
            padding-right: 3rem;
        }
        
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #1a73e8 0%, #4285f4 100%);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(26, 115, 232, 0.3);
        }
        
        .submit-btn:active {
            transform: translateY(0);
        }
        
        .submit-btn i {
            margin-right: 0.5rem;
        }
        
        .divider {
            text-align: center;
            margin: 2rem 0;
            position: relative;
            color: #666;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e5e7eb;
        }
        
        .divider span {
            background: white;
            padding: 0 1rem;
        }
        
        .quick-login {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .quick-btn {
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }
        
        .quick-btn:hover {
            border-color: #1a73e8;
            color: #1a73e8;
            background: #f0f4ff;
        }
        
        .quick-btn.active {
            border-color: #1a73e8;
            background: #1a73e8;
            color: white;
        }
        
        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
                max-width: 400px;
            }
            
            .login-left {
                padding: 2rem;
            }
            
            .login-left h2 {
                font-size: 1.5rem;
            }
            
            .login-left i {
                font-size: 3rem;
            }
            
            .login-right {
                padding: 2rem;
            }
            
            .quick-login {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <i class="fas fa-graduation-cap"></i>
            <h2>Welcome Back!</h2>
            <p>Access your academic counseling portal and continue your journey towards academic excellence.</p>
        </div>
        
        <div class="login-right">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Home
            </a>
            
            <div class="login-header">
                <h1>Sign In</h1>
                <p>Enter your credentials to access your dashboard</p>
            </div>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="user-type">User Type</label>
                    <select id="user-type" name="user_type" class="form-control" required>
                        <option value="">Select your role</option>
                        <option value="student" <?php echo $selected_type == 'student' ? 'selected' : ''; ?>>Student</option>
                        <option value="counselor" <?php echo $selected_type == 'counselor' ? 'selected' : ''; ?>>Counselor</option>
                        <option value="administrator" <?php echo $selected_type == 'administrator' ? 'selected' : ''; ?>>Administrator</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>

            <div class="signup-link">
                <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
            </div>
            
            
            <div class="divider">
                <span>Quick Access</span>
            </div>
            
            <div class="quick-login">
                <button type="button" class="quick-btn" onclick="quickLogin('student')">
                    <i class="fas fa-user-graduate"></i><br>Student
                </button>
                <button type="button" class="quick-btn" onclick="quickLogin('counselor')">
                    <i class="fas fa-chalkboard-teacher"></i><br>Counselor
                </button>
                <button type="button" class="quick-btn" onclick="quickLogin('administrator')">
                    <i class="fas fa-user-cog"></i><br>Admin
                </button>
            </div>
        </div>
    </div>

    <script>
        function quickLogin(type) {
            document.getElementById('user-type').value = type;
            
            // Remove active class from all buttons
            document.querySelectorAll('.quick-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Add active class to clicked button
            event.target.classList.add('active');
            
            // Demo credentials for testing
            const demoCredentials = {
                'student': {
                    email: 'colettebanla6@gmail.com',
                    password: 'password123'
                },
                'counselor': {
                    email: 'balonleslie@gmail.com',
                    password: 'password123'
                },
                'administrator': {
                    email: 'admin@yibs.edu',
                    password: 'password123'
                }
            };
            
            if (demoCredentials[type]) {
                document.getElementById('email').value = demoCredentials[type].email;
                document.getElementById('password').value = demoCredentials[type].password;
            }
        }
        
        // Auto-select user type if provided in URL
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const userType = urlParams.get('type');
            
            if (userType) {
                document.getElementById('user-type').value = userType;
                
                // Highlight corresponding quick button
                document.querySelectorAll('.quick-btn').forEach(btn => {
                    if (btn.textContent.toLowerCase().includes(userType)) {
                        btn.classList.add('active');
                    }
                });
            }
        });
    </script>
</body>
</html>
