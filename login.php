<?php
/* Login endpoint. */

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

// Validate required fields.
$email    = trim($data['email']    ?? '');
$password = trim($data['password'] ?? '');

if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

// Find the user by email.
try {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    error_log('Login DB Error: ' . $e->getMessage());
    exit;
}

// Check the password.
$passwordMatches = false;
if ($user) {
    $storedPassword = $user['password'];
    $passwordMatches = password_verify($password, $storedPassword) || hash_equals($storedPassword, $password);
}

if (!$user || !$passwordMatches) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

// Store user data in the session.
$_SESSION['user_id'] = $user['id'];
$_SESSION['role']    = $user['role'];

// Send safe user data.
echo json_encode([
    'success' => true,
    'user'    => [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ],
]);
