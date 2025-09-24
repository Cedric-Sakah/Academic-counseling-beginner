<?php
/**
 * Authentication Functions
 * Academic Counseling System
 */

require_once __DIR__ . '/config/config.php';

class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function login($email, $password, $user_type) {
    try {
        $query = "SELECT u.*, 
                  CASE 
                    WHEN u.user_type = 'student' THEN s.student_id
                    WHEN u.user_type = 'counselor' THEN c.counselor_id
                    WHEN u.user_type = 'administrator' THEN a.admin_id
                  END as role_id
                  FROM users u
                  LEFT JOIN students s ON u.user_id = s.user_id
                  LEFT JOIN counselors c ON u.user_id = c.user_id
                  LEFT JOIN administrators a ON u.user_id = a.user_id
                  WHERE u.email = :email AND u.user_type = :user_type AND u.status = 'active'";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_type', $user_type);
        $stmt->execute();
        
        $user = $stmt->fetch();

        // 🔹 Use direct comparison instead of password_verify
        if ($user && $password === $user['password_hash']) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['last_activity'] = time();
            
            return true;
        }
        
        return false;
    } catch(PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return false;
    }
}

    
    public function logout() {
        session_unset();
        session_destroy();
        redirect('index.php');
    }
    
    public function register($data) {
        try {
            // Check if email already exists
            $check_query = "SELECT user_id FROM users WHERE email = :email";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->bindParam(':email', $data['email']);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Hash password
            $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Begin transaction
            $this->db->beginTransaction();
            
            // Insert into users table
            $user_query = "INSERT INTO users (username, email, password_hash, first_name, last_name, phone, user_type) 
                          VALUES (:username, :email, :password_hash, :first_name, :last_name, :phone, :user_type)";
            
            $user_stmt = $this->db->prepare($user_query);
            $user_stmt->bindParam(':username', $data['username']);
            $user_stmt->bindParam(':email', $data['email']);
            $user_stmt->bindParam(':password_hash', $password_hash);
            $user_stmt->bindParam(':first_name', $data['first_name']);
            $user_stmt->bindParam(':last_name', $data['last_name']);
            $user_stmt->bindParam(':phone', $data['phone']);
            $user_stmt->bindParam(':user_type', $data['user_type']);
            
            $user_stmt->execute();
            $user_id = $this->db->lastInsertId();
            
            // Insert into role-specific table
            switch($data['user_type']) {
                case 'student':
                    $role_query = "INSERT INTO students (user_id, student_number, program, year_of_study) 
                                  VALUES (:user_id, :student_number, :program, :year_of_study)";
                    $role_stmt = $this->db->prepare($role_query);
                    $role_stmt->bindParam(':user_id', $user_id);
                    $role_stmt->bindParam(':student_number', $data['student_number']);
                    $role_stmt->bindParam(':program', $data['program']);
                    $role_stmt->bindParam(':year_of_study', $data['year_of_study']);
                    break;
                    
                case 'counselor':
                    $role_query = "INSERT INTO counselors (user_id, employee_id, department, specialization, office_location) 
                                  VALUES (:user_id, :employee_id, :department, :specialization, :office_location)";
                    $role_stmt = $this->db->prepare($role_query);
                    $role_stmt->bindParam(':user_id', $user_id);
                    $role_stmt->bindParam(':employee_id', $data['employee_id']);
                    $role_stmt->bindParam(':department', $data['department']);
                    $role_stmt->bindParam(':specialization', $data['specialization']);
                    $role_stmt->bindParam(':office_location', $data['office_location']);
                    break;
                    
                case 'administrator':
                    $role_query = "INSERT INTO administrators (user_id, employee_id, department, access_level) 
                                  VALUES (:user_id, :employee_id, :department, :access_level)";
                    $role_stmt = $this->db->prepare($role_query);
                    $role_stmt->bindParam(':user_id', $user_id);
                    $role_stmt->bindParam(':employee_id', $data['employee_id']);
                    $role_stmt->bindParam(':department', $data['department']);
                    $role_stmt->bindParam(':access_level', $data['access_level']);
                    break;
            }
            
            if (isset($role_stmt)) {
                $role_stmt->execute();
            }
            
            $this->db->commit();
            return ['success' => true, 'message' => 'Registration successful'];
            
        } catch(PDOException $e) {
            $this->db->rollback();
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    
    public function updateProfile($user_id, $data) {
        try {
            $query = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                     phone = :phone, updated_at = CURRENT_TIMESTAMP 
                     WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':user_id', $user_id);
            
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            return false;
        }
    }
    
    public function changePassword($user_id, $current_password, $new_password) {
        try {
            // Verify current password
            $query = "SELECT password_hash FROM users WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($current_password, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Update password
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP 
                           WHERE user_id = :user_id";
            
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindParam(':password_hash', $new_hash);
            $update_stmt->bindParam(':user_id', $user_id);
            
            if ($update_stmt->execute()) {
                return ['success' => true, 'message' => 'Password updated successfully'];
            }
            
            return ['success' => false, 'message' => 'Password update failed'];
            
        } catch(PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Password update failed'];
        }
    }
}
?>

