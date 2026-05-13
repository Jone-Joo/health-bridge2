<?php
/* Doctor appointments endpoint. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

// Require Doctor access.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Doctor login required.']);
    exit;
}

try {
    $db = getDB();
    
    // Get doctor info.
    $doctorStmt = $db->prepare('SELECT id, name, email FROM users WHERE id = ? AND role = "doctor"');
    $doctorStmt->execute([$_SESSION['user_id']]);
    $doctor = $doctorStmt->fetch();
    
    if (!$doctor) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Doctor profile not found.']);
        exit;
    }
    
    // Get this doctor's appointments.
    $apptStmt = $db->prepare(
        'SELECT id, user_id, patient_name, department, date, time, notes, status, created_at 
         FROM appointments 
         WHERE doctor_id = ? OR doctor = ?
         ORDER BY date DESC, time DESC'
    );
    $apptStmt->execute([$doctor['id'], $doctor['name']]);
    $appointments = $apptStmt->fetchAll();

    $notificationStmt = $db->prepare(
        'SELECT id, appointment_id, title, message, is_read, created_at
         FROM notifications
         WHERE doctor_id = ?
         ORDER BY created_at DESC
         LIMIT 10'
    );
    $notificationStmt->execute([$doctor['id']]);
    $notifications = $notificationStmt->fetchAll();
    
    echo json_encode([
        'success'      => true,
        'doctor'       => $doctor,
        'appointments' => $appointments,
        'notifications' => $notifications,
        'total'        => count($appointments)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
