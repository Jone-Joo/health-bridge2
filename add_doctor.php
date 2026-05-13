<?php
/* Add doctor endpoint for Admin. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Load the database helper.
require_once 'db.php';
// Start the user session.
session_start();

// Require Admin access.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required.']);
    exit;
}

// Read request data.
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');
$specialty = trim($data['specialty'] ?? 'General Practice');

// Validate input.
if (!$name || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}

try {
    $db = getDB();
    
    // Check for duplicate email.
    $check = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists.']);
        exit;
    }

    $db->beginTransaction();
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    
    // Insert the doctor account.
    $insert = $db->prepare(
        'INSERT INTO users (name, email, password, role, created_at)
         VALUES (?, ?, ?, ?, NOW())'
    );
    $insert->execute([$name, $email, $hashed, 'doctor']);
    
    // Get the new doctor ID.
    $doctorId = $db->lastInsertId();
    
    // Insert the public doctor profile.
    $doctorInsert = $db->prepare(
        'INSERT INTO doctors (name, specialty, rating, exp, available, emoji)
         VALUES (?, ?, ?, ?, ?, "DR")'
    );
    $doctorInsert->execute(array_slice([
        $name,
        $specialty,
        4.5,
        5,
        1,
        '👨‍⚕️'
    ], 0, 5));
    
    $db->commit();

    echo json_encode([
        'success' => true,
        'doctor' => [
            'id' => $doctorId,
            'name' => $name,
            'email' => $email,
            'role' => 'doctor'
        ]
    ]);
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
