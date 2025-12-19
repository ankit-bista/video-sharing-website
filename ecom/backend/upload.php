<?php
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to upload videos']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if file was uploaded
if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['video'];

// Validate file type
$allowed_types = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/webm', 'video/x-matroska'];
if (!in_array($file['type'], $allowed_types)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload a video file.']);
    exit;
}

// Check file size (100MB limit for free plan, 5GB for pro)
$max_size_free = 100 * 1024 * 1024; // 100MB
$max_size_pro = 5 * 1024 * 1024 * 1024; // 5GB

// Get user plan
$stmt = $conn->prepare("SELECT plan FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$max_size = ($user['plan'] === 'pro') ? $max_size_pro : $max_size_free;

if ($file['size'] > $max_size) {
    $max_mb = ($user['plan'] === 'pro') ? '5GB' : '100MB';
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => "File too large. Maximum size for {$user['plan']} plan is {$max_mb}"]);
    exit;
}

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/../uploads/';
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory. Please check permissions.']);
        exit;
    }
}

// Check if directory is writable
if (!is_writable($upload_dir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload directory is not writable. Please check permissions.']);
    exit;
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$unique_filename = uniqid('video_', true) . '_' . time() . '.' . $extension;
$file_path = $upload_dir . $unique_filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $file_path)) {
    http_response_code(500);
    $error_msg = 'Failed to save file';
    if (!is_writable($upload_dir)) {
        $error_msg .= ' - Directory not writable';
    } elseif (!file_exists($file['tmp_name'])) {
        $error_msg .= ' - Temporary file not found';
    } else {
        $error_msg .= ' - Check server logs for details';
    }
    echo json_encode(['success' => false, 'message' => $error_msg]);
    exit;
}

// Generate share URL
$share_code = bin2hex(random_bytes(16));
$share_url = $share_code;

// Save to database
$stmt = $conn->prepare("INSERT INTO videos (user_id, filename, original_filename, file_path, file_size, mime_type, share_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
$relative_path = 'uploads/' . $unique_filename;
$stmt->bind_param("isssiss", $user_id, $unique_filename, $file['name'], $relative_path, $file['size'], $file['type'], $share_url);

if ($stmt->execute()) {
    $video_id = $conn->insert_id;
    
    // Get base URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . '://' . $host . dirname(dirname($_SERVER['SCRIPT_NAME']));
    
    $video_url = $base_url . '/watch.php?v=' . $share_url;
    
    echo json_encode([
        'success' => true,
        'message' => 'Video uploaded successfully',
        'video' => [
            'id' => $video_id,
            'filename' => $file['name'],
            'url' => $video_url,
            'share_url' => $share_url
        ]
    ]);
} else {
    // Delete file if database insert failed
    unlink($file_path);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save video information: ' . $conn->error]);
}

