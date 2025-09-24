<?php
/**
 * Database Setup Script
 * Run this script to create the database and tables for the Academic Counseling System
 */

require_once 'config/database.php';

try {
    // Read the SQL file
    $sql_file = __DIR__ . '/academic_counseling_system.sql';
    
    if (!file_exists($sql_file)) {
        die("Error: SQL file not found. Please ensure academic_counseling_system.sql is in the root directory.\n");
    }
    
    $sql_content = file_get_contents($sql_file);
    
    if ($sql_content === false) {
        die("Error: Could not read SQL file.\n");
    }
    
    // Split SQL content into individual statements
    $statements = array_filter(
        array_map('trim', explode(';', $sql_content)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^\s*--/', $stmt);
        }
    );
    
    echo "Setting up Academic Counseling System Database...\n\n";
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (!empty(trim($statement))) {
            try {
                $db->exec($statement);
                echo "✓ Executed: " . substr(trim($statement), 0, 50) . "...\n";
            } catch (PDOException $e) {
                echo "✗ Error executing statement: " . $e->getMessage() . "\n";
                echo "Statement: " . substr(trim($statement), 0, 100) . "...\n\n";
            }
        }
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Database setup completed!\n";
    echo str_repeat("=", 50) . "\n\n";
    
    // Create default admin user
    echo "Creating default admin user...\n";
    
    $admin_username = 'admin';
    $admin_email = 'admin@counseling.system';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Check if admin user already exists
    $check_query = "SELECT user_id FROM users WHERE username = :username OR email = :email";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':username', $admin_username);
    $check_stmt->bindParam(':email', $admin_email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() == 0) {
        // Create admin user
        $user_query = "INSERT INTO users (username, email, password_hash, first_name, last_name, user_type, status) 
                      VALUES (:username, :email, :password, 'System', 'Administrator', 'administrator', 'active')";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':username', $admin_username);
        $user_stmt->bindParam(':email', $admin_email);
        $user_stmt->bindParam(':password', $admin_password);
        $user_stmt->execute();
        
        $admin_user_id = $db->lastInsertId();
        
        // Create administrator record
        $admin_query = "INSERT INTO administrators (user_id, employee_id, department, access_level) 
                       VALUES (:user_id, 'ADM001', 'Administration', 'super_admin')";
        $admin_stmt = $db->prepare($admin_query);
        $admin_stmt->bindParam(':user_id', $admin_user_id);
        $admin_stmt->execute();
        
        echo "✓ Default admin user created successfully!\n";
        echo "  Username: admin\n";
        echo "  Email: admin@counseling.system\n";
        echo "  Password: admin123\n";
        echo "  (Please change the password after first login)\n\n";
    } else {
        echo "✓ Admin user already exists.\n\n";
    }
    
    // Create sample data
    echo "Creating sample data...\n";
    
    // Sample counselor
    $counselor_check = "SELECT user_id FROM users WHERE email = 'counselor@test.com'";
    $counselor_stmt = $db->prepare($counselor_check);
    $counselor_stmt->execute();
    
    if ($counselor_stmt->rowCount() == 0) {
        $counselor_user_query = "INSERT INTO users (username, email, password_hash, first_name, last_name, user_type, status) 
                                VALUES ('counselor1', 'counselor@test.com', :password, 'John', 'Smith', 'counselor', 'active')";
        $counselor_user_stmt = $db->prepare($counselor_user_query);
        $counselor_user_stmt->bindParam(':password', password_hash('counselor123', PASSWORD_DEFAULT));
        $counselor_user_stmt->execute();
        
        $counselor_user_id = $db->lastInsertId();
        
        $counselor_query = "INSERT INTO counselors (user_id, employee_id, department, specialization, office_location, office_hours) 
                           VALUES (:user_id, 'CNS001', 'Student Services', 'Academic Planning', 'Building A, Room 101', 'Mon-Fri 9AM-5PM')";
        $counselor_stmt = $db->prepare($counselor_query);
        $counselor_stmt->bindParam(':user_id', $counselor_user_id);
        $counselor_stmt->execute();
        
        echo "✓ Sample counselor created (counselor@test.com / counselor123)\n";
    }
    
    // Sample student
    $student_check = "SELECT user_id FROM users WHERE email = 'student@test.com'";
    $student_stmt = $db->prepare($student_check);
    $student_stmt->execute();
    
    if ($student_stmt->rowCount() == 0) {
        $student_user_query = "INSERT INTO users (username, email, password_hash, first_name, last_name, user_type, status) 
                              VALUES ('student1', 'student@test.com', :password, 'Jane', 'Doe', 'student', 'active')";
        $student_user_stmt = $db->prepare($student_user_query);
        $student_user_stmt->bindParam(':password', password_hash('student123', PASSWORD_DEFAULT));
        $student_user_stmt->execute();
        
        $student_user_id = $db->lastInsertId();
        
        $student_query = "INSERT INTO students (user_id, student_number, program, year_of_study, academic_status, gpa) 
                         VALUES (:user_id, 'STU001', 'Computer Science', 2, 'active', 3.5)";
        $student_stmt = $db->prepare($student_query);
        $student_stmt->bindParam(':user_id', $student_user_id);
        $student_stmt->execute();
        
        echo "✓ Sample student created (student@test.com / student123)\n";
    }
    
    // Sample courses
    $courses = [
        ['CS101', 'Introduction to Computer Science', 'Basic concepts of computer science', 3, 'Computer Science', 'Fall'],
        ['CS102', 'Programming Fundamentals', 'Introduction to programming', 4, 'Computer Science', 'Spring'],
        ['MATH101', 'Calculus I', 'Differential calculus', 4, 'Mathematics', 'Fall'],
        ['ENG101', 'English Composition', 'Academic writing skills', 3, 'English', 'All']
    ];
    
    foreach ($courses as $course) {
        $course_check = "SELECT course_id FROM course_catalog WHERE course_code = :code";
        $course_check_stmt = $db->prepare($course_check);
        $course_check_stmt->bindParam(':code', $course[0]);
        $course_check_stmt->execute();
        
        if ($course_check_stmt->rowCount() == 0) {
            $course_query = "INSERT INTO course_catalog (course_code, course_name, description, credits, department, semester_offered, status) 
                            VALUES (:code, :name, :description, :credits, :department, :semester, 'active')";
            $course_stmt = $db->prepare($course_query);
            $course_stmt->bindParam(':code', $course[0]);
            $course_stmt->bindParam(':name', $course[1]);
            $course_stmt->bindParam(':description', $course[2]);
            $course_stmt->bindParam(':credits', $course[3]);
            $course_stmt->bindParam(':department', $course[4]);
            $course_stmt->bindParam(':semester', $course[5]);
            $course_stmt->execute();
        }
    }
    
    echo "✓ Sample courses created\n\n";
    
    echo str_repeat("=", 50) . "\n";
    echo "Setup completed successfully!\n";
    echo str_repeat("=", 50) . "\n\n";
    
    echo "You can now access the system:\n";
    echo "• Admin Portal: /pages/admin/dashboard.php\n";
    echo "• Counselor Portal: /pages/counselor/dashboard.php\n";
    echo "• Student Portal: /pages/student/dashboard.php\n\n";
    
    echo "Default login credentials:\n";
    echo "• Admin: admin@counseling.system / admin123\n";
    echo "• Counselor: counselor@test.com / counselor123\n";
    echo "• Student: student@test.com / student123\n\n";
    
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Setup failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
