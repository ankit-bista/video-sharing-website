<?php
require "backend/db.php";

// Get video share URL from query parameter
$share_url = $_GET['v'] ?? '';

if (empty($share_url)) {
    die("Invalid video link");
}

// Get video information
$stmt = $conn->prepare("SELECT v.*, u.name as user_name FROM videos v JOIN users u ON v.user_id = u.id WHERE v.share_url = ?");
$stmt->bind_param("s", $share_url);
$stmt->execute();
$result = $stmt->get_result();
$video = $result->fetch_assoc();

if (!$video) {
    die("Video not found");
}

// Update view count
$update_stmt = $conn->prepare("UPDATE videos SET views = views + 1 WHERE id = ?");
$update_stmt->bind_param("i", $video['id']);
$update_stmt->execute();

// Get full file path
$file_path = __DIR__ . '/' . $video['file_path'];

if (!file_exists($file_path)) {
    die("Video file not found");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($video['original_filename']); ?> - VideoShare</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            padding: 2rem;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .video-wrapper {
            width: 100%;
            max-width: 100%;
            margin-bottom: 1.5rem;
        }
        video {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
        .video-info {
            margin-top: 1.5rem;
        }
        .video-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #333;
        }
        .video-meta {
            color: #666;
            font-size: 0.9rem;
            margin: 0.5rem 0;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 1rem;
            color: #007bff;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.html" class="back-link">← Back to Home</a>
        
        <div class="video-wrapper">
            <video controls autoplay>
                <source src="<?php echo htmlspecialchars($video['file_path']); ?>" type="<?php echo htmlspecialchars($video['mime_type']); ?>">
                Your browser does not support the video tag.
            </video>
        </div>

        <div class="video-info">
            <h1 class="video-title"><?php echo htmlspecialchars($video['original_filename']); ?></h1>
            <div class="video-meta">
                <p>Views: <?php echo $video['views']; ?></p>
                <p>Uploaded: <?php echo date('F j, Y', strtotime($video['created_at'])); ?></p>
                <p>Size: <?php echo round($video['file_size'] / (1024 * 1024), 2); ?> MB</p>
            </div>
        </div>
    </div>
</body>
</html>

