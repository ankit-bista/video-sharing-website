<?php
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get all videos for the user
$stmt = $conn->prepare("SELECT id, original_filename, file_size, share_url, views, created_at FROM videos WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$videos = [];
while ($row = $result->fetch_assoc()) {
    // Get base URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . '://' . $host . dirname(dirname($_SERVER['SCRIPT_NAME']));
    
    $videos[] = [
        'id' => $row['id'],
        'filename' => $row['original_filename'],
        'file_size' => $row['file_size'],
        'file_size_mb' => round($row['file_size'] / (1024 * 1024), 2) . ' MB',
        'share_url' => $row['share_url'],
        'watch_url' => $base_url . '/watch.php?v=' . $row['share_url'],
        'views' => $row['views'],
        'created_at' => $row['created_at'],
        'created_date' => date('M d, Y', strtotime($row['created_at']))
    ];
}

echo json_encode([
    'success' => true,
    'videos' => $videos,
    'count' => count($videos)
]);

