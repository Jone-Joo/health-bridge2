<?php
/* Appointment booking endpoint. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

// Read request data.
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$department  = trim($data['department']  ?? '');
$doctor      = trim($data['doctor']      ?? '');
$date        = trim($data['date']        ?? '');
$time        = trim($data['time']        ?? '');
$patientName = trim($data['patientName'] ?? '');
$notes       = trim($data['notes']       ?? '');

// Validate required fields.
if (!$department || !$doctor || !$date || !$time || !$patientName) {
    echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
    exit;
}

// Prevent past dates.
if ($date < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Please select a future date.']);
    exit;
}

try {
    $db = getDB();

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in before booking an appointment.']);
        exit;
    }

    $doctorStmt = $db->prepare(
        'SELECT id FROM users WHERE name = ? AND role = "doctor" LIMIT 1'
    );
    $doctorStmt->execute([$doctor]);
    $doctorRow = $doctorStmt->fetch();

    if (!$doctorRow) {
        echo json_encode(['success' => false, 'message' => 'Selected doctor is not available.']);
        exit;
    }

    // Insert the appointment.
    $stmt = $db->prepare(
        'INSERT INTO appointments (doctor_id, user_id, patient_name, department, doctor, date, time, notes, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "Pending", NOW())'
    );
    $stmt->execute([
        $doctorRow['id'],
        $userId,
        $patientName,
        $department,
        $doctor,
        $date,
        $time,
        $notes
    ]);

    // Get the new appointment ID.
    $newId = $db->lastInsertId();

    $notificationStmt = $db->prepare(
        'INSERT INTO notifications (doctor_id, appointment_id, title, message, is_read, created_at)
         VALUES (?, ?, ?, ?, 0, NOW())'
    );
    $notificationStmt->execute([
        $doctorRow['id'],
        $newId,
        'New Booking Request',
        $patientName . ' booked an appointment on ' . $date . ' at ' . $time . '.'
    ]);

    echo json_encode(['success' => true, 'id' => $newId]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Booking failed. Please try again.']);
}
