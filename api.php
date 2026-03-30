<?php
// backend/api.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

require 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

// 1. LIST QRs (GET)
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT q.*, COUNT(s.id) as scans FROM qr_codes q LEFT JOIN scan_logs s ON q.id = s.qr_code_id GROUP BY q.id ORDER BY q.created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// 2. CREATE QR (POST)
if ($method === 'POST') {
    
    // Debug: Check what data we received
    $name = $_POST['name'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $destination = $_POST['destination_url'] ?? '';

    // --- FILE UPLOAD LOGIC ---
    if (isset($_FILES['file_upload'])) {
        $fileError = $_FILES['file_upload']['error'];
        
        if ($fileError === UPLOAD_ERR_OK) {
            // A. Create uploads folder if it doesn't exist
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0777, true)) {
                    echo json_encode(["status" => "error", "message" => "Failed to create 'uploads' folder. Check permissions."]);
                    exit;
                }
            }

            // B. Generate unique name and move file
            $fileName = time() . '_' . basename($_FILES['file_upload']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['file_upload']['tmp_name'], $targetPath)) {
                // Generate the public URL
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
                $host = $_SERVER['HTTP_HOST'];
                // Clean up the path for the URL
                $basePath = str_replace(basename(__FILE__), '', $_SERVER['PHP_SELF']);
                $destination = "$protocol://$host" . $basePath . "uploads/" . $fileName;
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to move uploaded file."]);
                exit;
            }
        } else {
            // File error handling
            if ($fileError !== UPLOAD_ERR_NO_FILE) {
                echo json_encode(["status" => "error", "message" => "File upload error code: " . $fileError]);
                exit;
            }
        }
    }

    // --- DATABASE INSERT ---
    if (!empty($name) && !empty($slug) && !empty($destination)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO qr_codes (name, slug, destination_url) VALUES (?, ?, ?)");
            $stmt->execute([$name, $slug, $destination]);
            echo json_encode(["status" => "success", "message" => "QR Code Created!"]);
        } catch (PDOException $e) {
            // Duplicate Slug Error
            if ($e->getCode() == 23000) {
                echo json_encode(["status" => "error", "message" => "The Unique ID '$slug' is already taken."]);
            } else {
                echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
            }
        }
    } else {
        // Report exactly which field is missing
        $missing = [];
        if (empty($name)) $missing[] = "Name";
        if (empty($slug)) $missing[] = "Unique ID (Slug)";
        if (empty($destination)) $missing[] = "Destination/File";
        
        echo json_encode(["status" => "error", "message" => "Missing fields: " . implode(", ", $missing)]);
    }
    exit;
}
?>