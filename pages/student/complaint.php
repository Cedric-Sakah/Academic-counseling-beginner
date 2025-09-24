<?php
// complaint_form.php

require_once '../../includes/config/config.php'; // $db = PDO instance
$message = "";

// Fetch students for dropdown (optional)
try {
    $students = $db->query("SELECT user_id, CONCAT(first_name, ' ', last_name) AS name 
                            FROM users WHERE user_type = 'student' 
                            ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ DB Error: " . $e->getMessage());
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'student_id'     => $_POST['student_id'] ?? null,
        'complaint_date' => $_POST['complaint_date'] ?? null,
        'complaint_time' => $_POST['complaint_time'] ?? null,
        'subject'        => $_POST['subject'] ?? null,
        'description'    => $_POST['description'] ?? null,
        'status'         => $_POST['status'] ?? 'pending'
    ];

    $required = ['student_id','complaint_date','complaint_time','subject','description'];
    $errors = [];

    // Validate required fields
    foreach ($required as $field) {
        if (empty($data[$field])) $errors[] = "Missing: $field";
    }

    // Validate student exists
    if (!empty($data['student_id'])) {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE user_id = :id AND user_type = 'student'");
            $stmt->execute([':id' => $data['student_id']]);
            if (!$stmt->fetchColumn()) $errors[] = "Invalid Student ID";
        } catch (PDOException $e) {
            $errors[] = "DB Error checking student: " . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        $message = "❌ " . implode(', ', $errors);
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO complaints 
                (student_id, complaint_date, complaint_time, subject, description, status, created_at, updated_at)
                VALUES (:student_id, :complaint_date, :complaint_time, :subject, :description, :status, NOW(), NOW())");
            $stmt->execute([
                ':student_id'     => $data['student_id'],
                ':complaint_date' => $data['complaint_date'],
                ':complaint_time' => $data['complaint_time'],
                ':subject'        => $data['subject'],
                ':description'    => $data['description'],
                ':status'         => $data['status']
            ]);
            $message = "✅ Complaint submitted successfully! ID: " . $db->lastInsertId();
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
<title>Submit Complaint</title>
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
    input:focus, textarea:focus {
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
    .status-input {
        background: #e0e7ff;
        color: #333;
        font-weight: 500;
    }
    .message {
        text-align: center;
        margin-bottom: 18px;
        padding: 10px 0;
        border-radius: 6px;
        font-weight: 500;
    }
    .message-success {
        background: #e6ffed;
        color: #1a7f37;
        border: 1px solid #b7f5c2;
    }
    .message-error {
        background: #fff0f0;
        color: #d32f2f;
        border: 1px solid #f5b7b7;
    }
</style>
<script>
function showConfirmation() {
    alert("✅ Your complaint has been successfully submitted!");
}
</script>
</head>
<body>
<div class="container">
    <h2>Submit Complaint</h2>
    <?php if (!empty($message)): ?>
        <p class="message <?php echo strpos($message, '✅') !== false ? 'message-success' : 'message-error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" onsubmit="showConfirmation()">
        <label>Student ID:</label>
        <input type="number" name="student_id" placeholder="Enter your Student ID" required>

        <label>Date:</label>
        <input type="date" name="complaint_date" value="<?php echo date('Y-m-d'); ?>" required>

        <label>Time:</label>
        <input type="time" name="complaint_time" value="<?php echo date('H:i'); ?>" required>

        <label>Subject:</label>
        <input type="text" name="subject" maxlength="200" placeholder="Brief description" required>

        <label>Description:</label>
        <textarea name="description" rows="6" maxlength="1000" placeholder="Detailed description..." required></textarea>

        <label>Status:</label>
        <input type="text" name="status" value="pending" class="status-input" readonly>

        <button type="submit">Submit Complaint</button>
    </form>
</div>
</body>
</html>
