<?php
/**
 * Helper Functions
 * Academic Counseling System
 */

require_once __DIR__ . '/config/config.php';

function getStudentProfile($db, $user_id) {
    try {
        $stmt = $db->prepare("
            SELECT u.*, s.student_number, s.program, s.year_of_study
            FROM users u
            LEFT JOIN students s ON u.user_id = s.user_id
            WHERE u.user_id = :user_id AND u.user_type = 'student' AND u.status = 'active'
        ");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Return empty array instead of false to avoid null errors
        return $profile ? $profile : [];
        
    } catch(PDOException $e) {
        error_log("Error fetching student profile: " . $e->getMessage());
        return [];
    }
}


function getStudentAppointments($db, $student_id, $limit = null) {
    try {
        $query = "SELECT a.*, u.first_name, u.last_name 
                 FROM appointments a
                 JOIN counselors c ON a.counselor_id = c.counselor_id
                 JOIN users u ON c.user_id = u.user_id
                 WHERE a.student_id = :student_id 
                 ORDER BY a.appointment_date DESC, a.appointment_time DESC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting student appointments: " . $e->getMessage());
        return [];
    }
}

function getStudentAcademicRecords($db, $student_id) {
    try {
        $query = "SELECT * FROM academic_records 
                 WHERE student_id = :student_id 
                 ORDER BY year DESC, semester DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting academic records: " . $e->getMessage());
        return [];
    }
}

function bookAppointment($db, $student_id, $counselor_id, $appointment_date, $appointment_time, $appointment_type, $notes = null) {
    try {
        // Check if counselor is available at that time
        $check_query = "SELECT appointment_id FROM appointments 
                       WHERE counselor_id = :counselor_id 
                       AND appointment_date = :appointment_date 
                       AND appointment_time = :appointment_time 
                       AND status NOT IN ('cancelled', 'no_show')";
        
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':counselor_id', $counselor_id);
        $check_stmt->bindParam(':appointment_date', $appointment_date);
        $check_stmt->bindParam(':appointment_time', $appointment_time);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Time slot not available'];
        }
        
        $query = "INSERT INTO appointments (student_id, counselor_id, appointment_date, appointment_time, appointment_type, notes) 
                 VALUES (:student_id, :counselor_id, :appointment_date, :appointment_time, :appointment_type, :notes)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':counselor_id', $counselor_id);
        $stmt->bindParam(':appointment_date', $appointment_date);
        $stmt->bindParam(':appointment_time', $appointment_time);
        $stmt->bindParam(':appointment_type', $appointment_type);
        $stmt->bindParam(':notes', $notes);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Appointment booked successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to book appointment'];
        
    } catch(PDOException $e) {
        error_log("Error booking appointment: " . $e->getMessage());
        return ['success' => false, 'message' => 'Booking failed'];
    }
}

// Counselor Functions
function getCounselorProfile($db, $counselor_id) {
    try {
        $query = "SELECT u.*, c.* FROM users u 
                 JOIN counselors c ON u.user_id = c.user_id 
                 WHERE c.counselor_id = :counselor_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':counselor_id', $counselor_id);
        $stmt->execute();
        
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting counselor profile: " . $e->getMessage());
        return false;
    }
}

function getCounselorAppointments($db, $counselor_id, $date = null) {
    try {
        $query = "SELECT a.*, u.first_name, u.last_name, s.student_number 
                 FROM appointments a
                 JOIN students s ON a.student_id = s.student_id
                 JOIN users u ON s.user_id = u.user_id
                 WHERE a.counselor_id = :counselor_id";
        
        if ($date) {
            $query .= " AND a.appointment_date = :date";
        }
        
        $query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':counselor_id', $counselor_id);
        
        if ($date) {
            $stmt->bindParam(':date', $date);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting counselor appointments: " . $e->getMessage());
        return [];
    }
}

function getCounselorStudents($db, $counselor_id) {
    try {
        $query = "SELECT DISTINCT u.*, s.* 
                 FROM appointments a
                 JOIN students s ON a.student_id = s.student_id
                 JOIN users u ON s.user_id = u.user_id
                 WHERE a.counselor_id = :counselor_id
                 ORDER BY u.last_name, u.first_name";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':counselor_id', $counselor_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting counselor students: " . $e->getMessage());
        return [];
    }
}

// Admin Functions
function getAllUsers($db, $user_type = null) {
    try {
        $query = "SELECT u.*, 
                  CASE 
                    WHEN u.user_type = 'student' THEN s.student_number
                    WHEN u.user_type = 'counselor' THEN c.employee_id
                    WHEN u.user_type = 'administrator' THEN a.employee_id
                  END as identifier,
                  CASE 
                    WHEN u.user_type = 'student' THEN s.program
                    WHEN u.user_type = 'counselor' THEN c.department
                    WHEN u.user_type = 'administrator' THEN a.department
                  END as department_program
                  FROM users u
                  LEFT JOIN students s ON u.user_id = s.user_id
                  LEFT JOIN counselors c ON u.user_id = c.user_id
                  LEFT JOIN administrators a ON u.user_id = a.user_id";
        
        if ($user_type) {
            $query .= " WHERE u.user_type = :user_type";
        }
        
        $query .= " ORDER BY u.created_at DESC";
        
        $stmt = $db->prepare($query);
        
        if ($user_type) {
            $stmt->bindParam(':user_type', $user_type);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting users: " . $e->getMessage());
        return [];
    }
}

function getAllCourses($db) {
    try {
        $query = "SELECT * FROM course_catalog WHERE status = 'active' ORDER BY course_name";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting courses: " . $e->getMessage());
        return [];
    }
}

function addCourse($db, $course_data) {
    try {
        $query = "INSERT INTO course_catalog (course_code, course_name, description, credits, prerequisites, department, semester_offered) 
                 VALUES (:course_code, :course_name, :description, :credits, :prerequisites, :department, :semester_offered)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':course_code', $course_data['course_code']);
        $stmt->bindParam(':course_name', $course_data['course_name']);
        $stmt->bindParam(':description', $course_data['description']);
        $stmt->bindParam(':credits', $course_data['credits']);
        $stmt->bindParam(':prerequisites', $course_data['prerequisites']);
        $stmt->bindParam(':department', $course_data['department']);
        $stmt->bindParam(':semester_offered', $course_data['semester_offered']);
        
        return $stmt->execute();
    } catch(PDOException $e) {
        error_log("Error adding course: " . $e->getMessage());
        return false;
    }
}

function getSystemStats($db) {
    try {
        $stats = [];
        
        // Total users by type
        $user_query = "SELECT user_type, COUNT(*) as count FROM users WHERE status = 'active' GROUP BY user_type";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute();
        $user_results = $user_stmt->fetchAll();
        
        foreach ($user_results as $result) {
            $stats[$result['user_type'] . '_count'] = $result['count'];
        }
        
        // Total appointments
        $appointment_query = "SELECT COUNT(*) as count FROM appointments";
        $appointment_stmt = $db->prepare($appointment_query);
        $appointment_stmt->execute();
        $stats['total_appointments'] = $appointment_stmt->fetch()['count'];
        
        // Total courses
        $course_query = "SELECT COUNT(*) as count FROM course_catalog WHERE status = 'active'";
        $course_stmt = $db->prepare($course_query);
        $course_stmt->execute();
        $stats['total_courses'] = $course_stmt->fetch()['count'];
        
        return $stats;
    } catch(PDOException $e) {
        error_log("Error getting system stats: " . $e->getMessage());
        return [];
    }
}

// General Functions
function getAllCounselors($db) {
    try {
        $query = "SELECT c.counselor_id, u.first_name, u.last_name, c.department, c.specialization 
                 FROM counselors c
                 JOIN users u ON c.user_id = u.user_id
                 WHERE u.status = 'active'
                 ORDER BY u.last_name, u.first_name";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting counselors: " . $e->getMessage());
        return [];
    }
}

function sendNotification($db, $user_id, $title, $message, $type = 'system') {
    try {
        $query = "INSERT INTO notifications (user_id, title, message, notification_type) 
                 VALUES (:user_id, :title, :message, :notification_type)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':notification_type', $type);
        
        return $stmt->execute();
    } catch(PDOException $e) {
        error_log("Error sending notification: " . $e->getMessage());
        return false;
    }
}

function getNotifications($db, $user_id, $unread_only = false) {
    try {
        $query = "SELECT * FROM notifications WHERE user_id = :user_id";
        
        if ($unread_only) {
            $query .= " AND is_read = 0";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}
?>

