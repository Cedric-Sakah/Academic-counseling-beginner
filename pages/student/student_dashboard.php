<?php
// student_dashboard.php - Main Student Dashboard
session_start();

// Set a default student_id if not in session (for testing purposes)
if (!isset($_SESSION['student_id'])) {
    $_SESSION['student_id'] = '12345'; // You can remove this line in production
}

$student_name = $_SESSION['student_name'] ?? 'Student';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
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
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Student Dashboard</h1>
            <p class="welcome-message">Welcome, <?php echo htmlspecialchars($student_name); ?>!</p>
        </div>

        <div class="action-buttons">
            <button class="action-button appointment-button" onclick="openAppointmentModal()">
                <div class="button-icon">📅</div>
                <div class="button-content">
                    <h3>Schedule Appointment</h3>
                    <p>Book a session with a counselor</p>
                </div>
            </button>

            <button class="action-button complaint-button" onclick="openComplaintModal()">
                <div class="button-icon">📝</div>
                <div class="button-content">
                    <h3>Submit Complaint</h3>
                    <p>Report an issue or concern</p>
                </div>
            </button>
        </div>

        <div class="dashboard-info">
            <h3>Quick Actions</h3>
            <p>Use the buttons above to quickly schedule appointments or submit complaints. Your requests will be processed promptly by our administrative team.</p>
        </div>
    </div>

    <?php
    // Include the modal components
    include 'appointment_modal.php';
    include 'complaint_modal.php';
    ?>

</body>
</html>

