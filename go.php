<?php
require 'db.php';

// Get the slug from URL: localhost/backend/go.php?id=server-01
$slug = $_GET['id'] ?? '';

if ($slug) {
    // Find destination
    $stmt = $pdo->prepare("SELECT id, destination_url FROM qr_codes WHERE slug = ?");
    $stmt->execute([$slug]);
    $qr = $stmt->fetch();

    if ($qr) {
        // LOG THE SCAN (Tracking)
        $agent = $_SERVER['HTTP_USER_AGENT'];
        $os = (strpos($agent, 'Android') !== false) ? 'Android' : ((strpos($agent, 'iPhone') !== false) ? 'iOS' : 'Desktop');
        
        $log = $pdo->prepare("INSERT INTO scan_logs (qr_code_id, ip_address, os) VALUES (?, ?, ?)");
        $log->execute([$qr['id'], $_SERVER['REMOTE_ADDR'], $os]);

        // REDIRECT
        header("Location: " . $qr['destination_url']);
        exit;
    }
}
echo "Invalid QR Code.";
?>