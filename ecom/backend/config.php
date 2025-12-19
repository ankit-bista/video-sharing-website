<?php
/**
 * API Configuration
 * Set the base URL for your API endpoints
 */

// Auto-detect the base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptPath = dirname($_SERVER['SCRIPT_NAME']);

// Base URL for API endpoints
define('API_BASE_URL', $protocol . '://' . $host . dirname($scriptPath) . '/backend/');

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'videoshare');

