<?php
// api.php
//require 'config.php';

// Go up one folder level to find config.php
// Go up one level, then into private/app
require 'config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? 'ct'; 

function getTableConfig($type) {
    if ($type === 'ct') {
        return [
            'table' => '`ct_stock`', 
            'id_col' => 'sr_no', 
            'name_col' => '`make details`', // UPDATED
            'id_identity' => 'ct_sr_no', 
            'vendor_col' => 'vendor_name',
            'price_col' => 'unit_price'     // UPDATED (Standardized)
        ];
    } elseif ($type === 'lt') {
        return [
            'table' => '`L&T Stock`', 
            'id_col' => 'id', 
            'name_col' => '`Pro. Details`', // UPDATED
            'id_identity' => 'cat_no', 
            'vendor_col' => 'vendor',
            'price_col' => 'unit_price'
        ];
    } elseif ($type === 'schneider') {
        return [
            'table' => '`schneider stock`', 
            'id_col' => 'id', 
            'name_col' => '`Pro. Details`', // UPDATED
            'id_identity' => 'cat_no', 
            'vendor_col' => 'vendor',
            'price_col' => 'unit_price'
        ];
    }
    return null;
}

$config = getTableConfig($type);
if (!$config) { echo json_encode(['error' => 'Invalid Type']); exit; }

// --- 1. FETCH DATA ---
if ($action === 'fetch') {
    try {
        $sql = "SELECT 
                {$config['id_col']} as id, 
                {$config['name_col']} as name, 
                {$config['id_identity']} as identity, 
                {$config['vendor_col']} as vendor, 
                quantity, 
                {$config['price_col']} as price, 
                total_amount, 
                description 
                FROM {$config['table']} 
                ORDER BY {$config['id_col']} DESC";
        
        $stmt = $pdo->query($sql);
        echo json_encode($stmt->fetchAll());
    } catch (PDOException $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// --- 2. ADD ITEM ---
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "INSERT INTO {$config['table']} 
                ({$config['name_col']}, {$config['id_identity']}, {$config['vendor_col']}, quantity, {$config['price_col']}, description) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_POST['name'], $_POST['identity'], $_POST['vendor'], $_POST['quantity'], $_POST['price'], $_POST['description']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) { 
        if ($e->getCode() == 23000) echo json_encode(['success' => false, 'error' => 'Duplicate Serial/Catalog Number!']);
        else echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// --- 3. UPDATE QUANTITY ---
if ($action === 'update_qty' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    try {
        $sql = "UPDATE {$config['table']} SET quantity = quantity + ? WHERE {$config['id_col']} = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([(int)$input['change'], $input['id']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()]); }
    exit;
}

// --- 4. DELETE ITEM ---
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    try {
        $sql = "DELETE FROM {$config['table']} WHERE {$config['id_col']} = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$input['id']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()]); }
    exit;
}

// --- 5. EDIT ITEM ---
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "UPDATE {$config['table']} SET 
                {$config['name_col']} = ?, 
                {$config['id_identity']} = ?, 
                {$config['vendor_col']} = ?, 
                {$config['price_col']} = ?, 
                description = ? 
                WHERE {$config['id_col']} = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_POST['name'], $_POST['identity'], $_POST['vendor'], $_POST['price'], $_POST['description'], $_POST['id']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()]); }
    exit;
}
?>