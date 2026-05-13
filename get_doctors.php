<?php
/* Public doctor list endpoint. */

// Return JSON to the browser.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load the database helper.
require_once 'db.php';

try {
    $db   = getDB();
    // Get doctors by rating.
    $stmt = $db->query('SELECT id, name, specialty, rating, exp, available, emoji FROM doctors ORDER BY rating DESC');
    $doctors = $stmt->fetchAll();

    echo json_encode($doctors);

} catch (Exception $e) {
    // Return an empty list if loading fails.
    echo json_encode([]);
}
