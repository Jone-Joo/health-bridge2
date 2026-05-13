<?php
/* Return appointments for the active user. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

// Guests get an empty list.
$userId = $_SESSION['user_id'] ?? null;
$role   = $_SESSION['role']    ?? 'patient';

if (!$userId) {
    echo json_encode([]);
    exit;
}

try {
    $db = getDB();

    if ($role === 'admin') {
        // Admin sees all appointments.
        $stmt = $db->query(
            'SELECT id, patient_name, department, doctor, date, time, notes, status
             FROM appointments ORDER BY date DESC, time DESC'
        );
    } else {
        // Patients see only their appointments.
        $stmt = $db->prepare(
            'SELECT id, patient_name, department, doctor, date, time, notes, status
             FROM appointments WHERE user_id = ? ORDER BY date DESC, time DESC'
        );
        $stmt->execute([$userId]);
    }

    echo json_encode($stmt->fetchAll());

} catch (Exception $e) {
    echo json_encode([]);
}
