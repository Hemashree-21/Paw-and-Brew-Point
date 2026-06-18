<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

// Standalone DB — no require, no includes, works on its own
try {
    $db = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // Create table automatically if it doesn't exist yet
    $db->exec('CREATE TABLE IF NOT EXISTS menu_availability (
        item_key    VARCHAR(60) PRIMARY KEY,
        is_available TINYINT(1) NOT NULL DEFAULT 1
    )');
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>'DB failed: '.$e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? 'get';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// GET — return list of unavailable item keys (used by menu.html)
if ($action === 'get') {
    $rows = $db->query('SELECT item_key FROM menu_availability WHERE is_available = 0')
               ->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success'=>true,'unavailable'=>$rows]);
    exit;
}

// TOGGLE — called by admin when flipping a single item switch
if ($action === 'toggle') {
    $key = trim($input['itemKey'] ?? '');
    $val = isset($input['available']) ? (int)(bool)$input['available'] : 1;
    if (!$key) { echo json_encode(['success'=>false,'error'=>'itemKey missing']); exit; }
    $db->prepare('INSERT INTO menu_availability (item_key, is_available) VALUES (?,?)
                  ON DUPLICATE KEY UPDATE is_available = VALUES(is_available)')
       ->execute([$key, $val]);
    echo json_encode(['success'=>true,'itemKey'=>$key,'available'=>(bool)$val]);
    exit;
}

// BULK_AVAILABLE — mark everything available
if ($action === 'bulk_available') {
    $db->exec('UPDATE menu_availability SET is_available = 1');
    echo json_encode(['success'=>true,'message'=>'All available']);
    exit;
}

// BULK_UNAVAILABLE — mark a list of keys as sold out
if ($action === 'bulk_unavailable') {
    $keys = $input['keys'] ?? [];
    if (empty($keys)) { echo json_encode(['success'=>false,'error'=>'no keys']); exit; }
    $stmt = $db->prepare('INSERT INTO menu_availability (item_key, is_available) VALUES (?,0)
                          ON DUPLICATE KEY UPDATE is_available = 0');
    foreach ($keys as $k) { $stmt->execute([trim($k)]); }
    echo json_encode(['success'=>true,'message'=>'Marked sold out']);
    exit;
}

echo json_encode(['success'=>false,'error'=>'Unknown action: '.$action]);