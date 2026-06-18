<?php
session_set_cookie_params(['samesite' => 'Lax', 'httponly' => true]);
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

// ── READ BODY ONCE (php://input can only be read once) ────────────────────────
$_BODY = json_decode(file_get_contents('php://input'), true) ?? [];

// ── DATABASE CONNECTION ───────────────────────────────────────────────────────
// Self-contained so it works regardless of db.php path issues
$pdo = null;
try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? $_BODY['action'] ?? '';

// ── ADMIN LOGIN ──────────────────────────────────────────────────────────────
if ($action === 'login') {
    $data = $_BODY;
    $username = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && $admin['password'] === $password) {
        // Store in session — works even if token columns don't exist
        $_SESSION['pb_admin_user'] = $admin['username'];
        $_SESSION['pb_admin_id']   = $admin['id'];

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+8 hours'));
        // Store token if columns exist, otherwise just return success
        try {
            $cols = array_column($pdo->query("DESCRIBE admin_users")->fetchAll(), 'Field');
            if (in_array('token', $cols) && in_array('token_expires', $cols)) {
                $pdo->prepare("UPDATE admin_users SET token=?, token_expires=? WHERE id=?")
                    ->execute([$token, $expires, $admin['id']]);
            } elseif (in_array('token', $cols)) {
                $pdo->prepare("UPDATE admin_users SET token=? WHERE id=?")->execute([$token, $admin['id']]);
            }
        } catch (Exception $e) { /* column may not exist, ignore */ }
        echo json_encode(['success' => true, 'token' => $token, 'username' => $admin['username']]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
    }
    exit;
}

// ── TOKEN VERIFICATION (for all other actions) ───────────────────────────────
function verifyAdmin($pdo) {
    global $_BODY;

    // 1. PHP session — set at login, most reliable
    if (!empty($_SESSION['pb_admin_user'])) return true;

    // Read token from header, GET param, or POST body (all three sources)
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $token = $headers['X-Admin-Token'] 
           ?? $headers['x-admin-token'] 
           ?? $_GET['token'] 
           ?? $_BODY['token']
           ?? '';

    if (empty($token)) return false;

    // Try token with expiry
    try {
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE token = ? AND token_expires > NOW()");
        $stmt->execute([$token]);
        if ($stmt->fetch()) return true;
    } catch (Exception $e) {}

    // Fallback: token without expiry (covers cases where token_expires column missing)
    try {
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE token = ?");
        $stmt->execute([$token]);
        if ($stmt->fetch()) return true;
    } catch (Exception $e) {}

    return false;
}

// ── STATS ────────────────────────────────────────────────────────────────────
if ($action === 'stats') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }

    $stats = [];
    foreach (['orders','users','reservations','reviews','donations','game_bookings'] as $table) {
        try {
            $stats[$table] = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        } catch (Exception $e) { $stats[$table] = 0; }
    }
    try {
        $stats['revenue'] = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    } catch (Exception $e) { $stats['revenue'] = 0; }

    echo json_encode(['success' => true, 'stats' => $stats]);
    exit;
}

// ── ORDERS ───────────────────────────────────────────────────────────────────
if ($action === 'get_orders') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        try {
            $orders = $pdo->query("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) as user_name, u.email as user_email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            $orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['success' => true, 'orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_order_status') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    $data = $_BODY;
    $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$data['status'], $data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// ── RESERVATIONS ─────────────────────────────────────────────────────────────
if ($action === 'get_reservations') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        try {
            $rows = $pdo->query("SELECT r.*, CONCAT(u.first_name,' ',u.last_name) as user_name FROM reservations r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.reservation_date DESC, r.reservation_time DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            $rows = $pdo->query("SELECT * FROM reservations ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['success' => true, 'reservations' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_reservation_status') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    $data = $_BODY;
    $pdo->prepare("UPDATE reservations SET status=? WHERE id=?")->execute([$data['status'], $data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// ── REVIEWS ──────────────────────────────────────────────────────────────────
if ($action === 'get_reviews') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        try {
            $rows = $pdo->query("SELECT r.*, CONCAT(u.first_name,' ',u.last_name) as user_name FROM reviews r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            $rows = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['success' => true, 'reviews' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_review') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    $data = $_BODY;
    $pdo->prepare("DELETE FROM reviews WHERE id=?")->execute([$data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// ── USERS ─────────────────────────────────────────────────────────────────────
if ($action === 'get_users') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        $rows = $pdo->query("SELECT id, name, email, brew_points, created_at FROM users ORDER BY created_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'users' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ── DONATIONS ────────────────────────────────────────────────────────────────
if ($action === 'get_donations') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        try {
            $rows = $pdo->query("SELECT d.*, CONCAT(u.first_name,' ',u.last_name) as user_name FROM donations d LEFT JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            $rows = $pdo->query("SELECT * FROM donations ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['success' => true, 'donations' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ── GAME BOOKINGS ────────────────────────────────────────────────────────────
if ($action === 'get_game_bookings') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        $rows = $pdo->query("SELECT gb.*, u.name as user_name FROM game_bookings gb LEFT JOIN users u ON gb.user_id = u.id ORDER BY gb.created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'bookings' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ── MENU ─────────────────────────────────────────────────────────────────────
if ($action === 'get_menu') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    try {
        $rows = $pdo->query("SELECT * FROM menu_items ORDER BY category, name")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'items' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'toggle_menu_item') {
    if (!verifyAdmin($pdo)) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
    $data = $_BODY;
    try {
        $pdo->prepare("UPDATE menu_items SET available=? WHERE id=?")->execute([$data['available'], $data['id']]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['error' => 'Unknown action: ' . $action]);