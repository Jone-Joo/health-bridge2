<?php
// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to view messages.']);
    exit;
}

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

    $stmt = $db->prepare(
        'SELECT id, appointment_id, title, message, is_read, created_at
         FROM patient_notifications
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT 10'
    );
    $stmt->execute([$userId]);

    echo json_encode(['success' => true, 'notifications' => $stmt->fetchAll()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load messages.']);
}
