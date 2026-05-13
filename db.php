<?php
/* Database connection helper. */

// Database settings.

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'healthbridge');
define('DB_PORT', '3307');

/* Open a PDO connection. */
function getDB(): PDO {
    // Build the MySQL connection string.
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    if (DB_PORT !== '') {
        $dsn .= ';port=' . DB_PORT;
    }

    $options = [
        // Throw exceptions on database errors.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Return rows as associative arrays.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Use real prepared statements.
        PDO::ATTR_EMULATE_PREPARES   => false,
        // Stop slow connection attempts.
        PDO::ATTR_TIMEOUT            => 3,
    ];

    return new PDO($dsn, DB_USER, DB_PASS, $options);
}

/* Development error logging. */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
