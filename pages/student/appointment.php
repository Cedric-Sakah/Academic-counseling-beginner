<?php
// appointment_form.php

require_once '../../includes/config/config.php'; // Make sure $db is a PDO instance
$message = "";

// Fetch counselors: Show all counselors
try {
    $counselors = $db->query("SELECT user_id, CONCAT(first_name, ' ', last_name) AS name FROM users WHERE user_type = 'counselor' ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ DB Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'student_id'       => $_POST['student_id'] ?? null,
        'counselor_id'     => $_POST['counselor_id'] ?? null,
        'appointment_date' => $_POST['appointment_date'] ?? null,
        'appointment_time' => $_POST['appointment_time'] ?? null,
        'duration'         => $_POST['duration'] ?? null,
        'appointment_type' => $_POST['appointment_type'] ?? null,
        'status'           => $_POST['status'] ?? 'pending',
        'notes'            => $_POST['notes'] ?? ''
    ];

    $required = ['student_id', 'counselor_id', 'appointment_date', 'appointment_time', 'duration', 'appointment_type'];
    $errors = [];

    // Validate required fields
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $errors[] = "Missing: $field";
        }
    }

    // Validate student_id exists and is a student
    if (!empty($data['student_id'])) {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE user_id = :id AND user_type = 'student'");
            $stmt->execute([':id' => $data['student_id']]);
            $studentExists = $stmt->fetchColumn();

            if (!$studentExists) {
                $errors[] = "Invalid Student ID";
            }
        } catch (PDOException $e) {
            $errors[] = "DB Error while checking student: " . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        $message = "Error: " . implode(', ', $errors);
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO appointments 
                (student_id, counselor_id, appointment_date, appointment_time, duration, appointment_type, status, notes, created_at, updated_at)
                VALUES (:student_id, :counselor_id, :appointment_date, :appointment_time, :duration, :appointment_type, :status, :notes, NOW(), NOW())
            ");
            $stmt->execute([
                ':student_id'       => $data['student_id'],
                ':counselor_id'     => $data['counselor_id'],
                ':appointment_date' => $data['appointment_date'],
                ':appointment_time' => $data['appointment_time'],
                ':duration'         => (int)$data['duration'],
                ':appointment_type' => $data['appointment_type'],
                ':status'           => $data['status'],
                ':notes'            => $data['notes']
            ]);
            $message = "✅ Appointment saved successfully! ID: " . $db->lastInsertId();
        } catch (PDOException $e) {
            $message = "❌ DB Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Appointment</title>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: #f4f8fb;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 480px;
            margin: 40px auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            padding: 32px 24px;
        }
        h2 {
            text-align: center;
            color: #2e5bff;
            margin-bottom: 24px;
            font-weight: 700;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #333;
        }
        input[type="number"],
        input[type="date"],
        input[type="time"],
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 18px;
            border: 1px solid #dbeafe;
            border-radius: 6px;
            font-size: 1rem;
            background: #f6faff;
            transition: border-color 0.2s;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #2e5bff;
            outline: none;
            background: #fff;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background: #2e5bff;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 8px;
        }
        button[type="submit"]:hover {
            background: #1e3fa3;
        }
        .message {
            text-align: center;
            margin-bottom: 18px;
            color: #333;
        }
    </style>
    <script>
        function showConfirmation() {
            alert("✅ Your appointment has been successfully submitted!");
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Create Appointment</h2>
        <?php if (!empty($message)): ?>
            <p class="message"><strong><?php echo htmlspecialchars($message); ?></strong></p>
        <?php endif; ?>
        <form method="POST" onsubmit="showConfirmation()">
            <label>Student ID:</label>
            <input type="number" name="student_id" placeholder="Enter your Student ID" required><br>

            <label>Counselor:</label>
            <select name="counselor_id" required>
                <option value="">-- Select Counselor --</option>
                <?php foreach ($counselors as $counselor): ?>
                    <option value="<?php echo $counselor['user_id']; ?>"><?php echo htmlspecialchars($counselor['name']); ?></option>
                <?php endforeach; ?>
            </select><br>

            <label>Date:</label>
            <input type="date" name="appointment_date" required><br>

            <label>Time:</label>
            <input type="time" name="appointment_time" required><br>

            <label>Duration (minutes):</label>
            <select name="duration" required>
                <option value="30">30</option>
                <option value="45">45</option>
                <option value="60">60</option>
            </select><br>

            <label>Type:</label>
            <select name="appointment_type" required>
                <option value="counseling">Counseling</option>
                <option value="academic">Academic</option>
                <option value="career">Career</option>
                <option value="personal">Personal</option>
            </select><br>

            <label>Status:</label>
            <input type="text" name="status" value="pending"><br>

            <label>Notes:</label><br>
            <textarea name="notes"></textarea><br>

            <button type="submit">Save Appointment</button>
        </form>
    </div>
</body>
</html>
