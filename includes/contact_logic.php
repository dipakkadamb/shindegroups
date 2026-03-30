<?php
// 1. Secure Database Inclusion
// Adjust path if your secure_config is elsewhere
// Go up two levels if in 'includes' folder
// OR go up one level if you put this file directly in public_html

$dbPath = $_SERVER['DOCUMENT_ROOT'] . '/../includes/contact_config.php';


if (file_exists($dbPath)) {
    require_once $dbPath;
} else {
    // Fallback if you couldn't move folder outside public_html
    // Ideally, do not rely on this in production.
    die("Database configuration not found.");
}

$errors  = [];
$success = false;

// --- HANDLE POST (ADD CONTACT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '')    $errors[] = 'Name is required';
    if ($phone === '')   $errors[] = 'Mobile number is required';
    if ($company === '') $errors[] = 'Company name is required';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    $emailForDb = ($email === '') ? null : $email;

    if (!$errors) {
        try {
            $sql = "INSERT INTO contacts (name, email, phone, company, message)
                    VALUES (:name, :email, :phone, :company, :message)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name, 
                ':email' => $emailForDb, 
                ':phone' => $phone, 
                ':company' => $company, 
                ':message' => $message
            ]);
            $success = true;
            $_POST = []; // Clear form data
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $errors[] = 'This email already exists.';
            } else {
                error_log($e->getMessage());
                $errors[] = 'System error: Could not save contact.';
            }
        }
    }
}

// --- HANDLE GET (SEARCH & PAGINATION) ---
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = '';
$params = [];

if ($search !== '') {
    $where = "WHERE name LIKE :q OR company LIKE :q OR message LIKE :q";
    $params[':q'] = '%' . $search . '%';
}

// Count Total
$stmtCount = $pdo->prepare("SELECT COUNT(*) AS cnt FROM contacts $where");
$stmtCount->execute($params);
$totalRows  = (int)$stmtCount->fetch()['cnt'];
$totalPages = $totalRows > 0 ? (int)ceil($totalRows / $perPage) : 1;

// Fetch Data
$sql = "SELECT id, name, email, phone, company, message, created_at
        FROM contacts $where ORDER BY created_at DESC LIMIT :offset, :limit";
$stmt = $pdo->prepare($sql);

foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->execute();
$contacts = $stmt->fetchAll();
?>