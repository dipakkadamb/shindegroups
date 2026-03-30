<?php
session_start(); // 1. Start Session for Lock Screen

// --- CONFIGURATION ---
$LOCK_PIN = "1275"; // CHANGE THIS PIN
$dbPath = dirname(dirname(dirname(__DIR__))) . '/private/db_config/config.php';

// Fallback path if the first one fails
if (!file_exists($dbPath)) {
    $dbPath = $_SERVER['DOCUMENT_ROOT'] . '/../private/db_config/config.php';
}

// Initialize ALL variables to prevent "Undefined variable" errors
$errors = [];
$successMsg = '';
$errorMsg = ''; // For Lock Screen
$contacts = [];
$search = '';
$page = 1;
$totalPages = 1;
$locked = true; // Default to Locked

// --- 2. AUTHENTICATION LOGIC ---
if (isset($_SESSION['app_unlocked']) && $_SESSION['app_unlocked'] === true) {
    $locked = false;
}

// Handle PIN Submission
if (isset($_POST['auth_pin'])) {
    if ($_POST['auth_pin'] === $LOCK_PIN) {
        $_SESSION['app_unlocked'] = true;
        $locked = false;
        header("Location: index.php"); // Refresh to clear POST
        exit;
    } else {
        $errorMsg = "Incorrect PIN code.";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// --- 3. DATABASE & CRUD LOGIC (Only if Unlocked) ---
if (!$locked) {
    if (file_exists($dbPath)) {
        require_once $dbPath;
        
        try {
            // Check if $pdo exists from config
            if (!isset($pdo)) {
                throw new Exception("Database connection variable \$pdo not found.");
            }

            // --- HANDLE POST ACTIONS (Add/Edit/Delete) ---
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['auth_pin'])) {
                $action = $_POST['action'] ?? 'add';
                
                // DELETE
                if ($action === 'delete') {
                    $id = $_POST['id'] ?? 0;
                    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
                    $stmt->execute([$id]);
                    $successMsg = "Contact deleted successfully.";
                }
                // ADD / UPDATE
                else {
                    $name    = trim($_POST['name'] ?? '');
                    $email   = trim($_POST['email'] ?? '');
                    $phone   = trim($_POST['phone'] ?? '');
                    $company = trim($_POST['company'] ?? '');
                    $message = trim($_POST['message'] ?? '');
                    $id      = $_POST['id'] ?? '';

                    if ($name === '')  $errors[] = 'Name is required';
                    if ($phone === '') $errors[] = 'Phone is required';

                    $emailForDb = ($email === '') ? null : $email;

                    if (empty($errors)) {
                        if ($action === 'update' && !empty($id)) {
                            $sql = "UPDATE contacts SET name=?, email=?, phone=?, company=?, message=? WHERE id=?";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$name, $emailForDb, $phone, $company, $message, $id]);
                            $successMsg = "Contact updated successfully.";
                        } else {
                            $sql = "INSERT INTO contacts (name, email, phone, company, message) VALUES (?, ?, ?, ?, ?)";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$name, $emailForDb, $phone, $company, $message]);
                            $successMsg = "Contact added successfully.";
                        }
                    }
                }
            }

            // --- HANDLE SEARCH & LIST ---
            $search  = trim($_GET['q'] ?? '');
            $page    = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 10;
            $offset  = ($page - 1) * $perPage;

            $where = "";
            $params = [];

            if ($search) {
                $where = "WHERE name LIKE :q1 OR company LIKE :q2 OR phone LIKE :q3";
                $params = [':q1'=>"%$search%", ':q2'=>"%$search%", ':q3'=>"%$search%"];
            }

            // Count Total
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM contacts $where");
            $stmt->execute($params);
            $totalRows = $stmt->fetchColumn();
            $totalPages = ceil($totalRows / $perPage);
            if ($totalPages < 1) $totalPages = 1;

            // Fetch Data
            $sql = "SELECT * FROM contacts $where ORDER BY id DESC LIMIT $offset, $perPage";
            $stmt = $pdo->prepare($sql);
            foreach($params as $k=>$v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            // Catch DB errors so the page doesn't crash
            $errors[] = "System Error: " . $e->getMessage();
            $contacts = []; // Prevent 'count()' error in view
        }
    } else {
        $errors[] = "Configuration file not found at: $dbPath";
        $contacts = [];
    }
}
?>