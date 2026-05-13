<?php
/* Admin doctor list endpoint. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required.']);
    exit;
}

try {
    $db = getDB();
    
    $stmt = $db->prepare('SELECT id, name, email, phone, created_at FROM users WHERE role = "doctor" ORDER BY created_at DESC');
    $stmt->execute();
    $doctors = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'doctors' => $doctors,
        'total' => count($doctors)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
