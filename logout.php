<?php
/* Logout endpoint. */

// Clear the user session.
session_start();
session_destroy();

// Return JSON to the browser.
header('Content-Type: application/json');
echo json_encode(['success' => true]);
