<?php
// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

if (($_SESSION['role'] ?? '') !== 'doctor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Doctor login required.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);
$action = trim($data['action'] ?? '');

if (!$id || !in_array($action, ['accept', 'reject'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$status = $action === 'accept' ? 'Confirmed' : 'Cancelled';
$verb = $action === 'accept' ? 'accepted' : 'rejected';

try {
    $db = getDB();

    $db->exec(
        'CREATE TABLE IF NOT EXISTS patient_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            appointment_id INT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_patient_notifications_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $doctorStmt = $db->prepare('SELECT id, name FROM users WHERE id = ? AND role = "doctor"');
    $doctorStmt->execute([$_SESSION['user_id']]);
    $doctor = $doctorStmt->fetch();

    if (!$doctor) {
        echo json_encode(['success' => false, 'message' => 'Doctor profile not found.']);
        exit;
    }

    $stmt = $db->prepare(
        'SELECT a.id, a.user_id, a.patient_name, a.doctor, a.date, a.time, a.department
         FROM appointments a
         WHERE a.id = ? AND (a.doctor_id = ? OR a.doctor = ?)'
    );
    $stmt->execute([$id, $doctor['id'], $doctor['name']]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Appointment not found.']);
        exit;
    }

    $update = $db->prepare('UPDATE appointments SET status = ?, doctor_id = ? WHERE id = ?');
    $update->execute([$status, $doctor['id'], $id]);

    if (!empty($appointment['user_id'])) {
        $decision = $action === 'accept' ? 'approved' : 'rejected';
        $doctorName = preg_replace('/^Dr\.\s*/i', '', $doctor['name']);
        $message = 'Dr. ' . $doctorName . ' has ' . $decision . ' your ' .
            $appointment['department'] . ' appointment on ' . $appointment['date'] .
            ' at ' . $appointment['time'] . '.';

        $notify = $db->prepare(
            'INSERT INTO patient_notifications (user_id, appointment_id, title, message, is_read, created_at)
             VALUES (?, ?, ?, ?, 0, NOW())'
        );
        $notify->execute([
            $appointment['user_id'],
            $appointment['id'],
            $action === 'accept' ? 'Appointment approved' : 'Appointment rejected',
            $message
        ]);
    }

    echo json_encode(['success' => true, 'status' => $status]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Could not update appointment.']);
}
