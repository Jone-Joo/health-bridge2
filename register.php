<?php
/* Patient registration endpoint. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Load the database helper.
require_once 'db.php';

// Read request data.
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$name     = trim($data['name']     ?? '');
$email    = trim($data['email']    ?? '');
$password = trim($data['password'] ?? '');
$role     = 'patient';

// Validate required fields.
if (!$name || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// Validate email format.
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Validate password length.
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
        echo json_encode(['success' => false, 'message' => 'Email is already registered.']);
        exit;
    }

    // Hash the password.
    $hashed = password_hash($password, PASSWORD_DEFAULT); 

    // Insert the patient account.
    $insert = $db->prepare(
        'INSERT INTO users (name, email, password, role, created_at)
         VALUES (?, ?, ?, ?, NOW())'
    );
    $insert->execute([$name, $email, $hashed, $role]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
}
