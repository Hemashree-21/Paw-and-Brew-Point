<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true) ?? [];
$action   = $input['action']    ?? $_GET['action'] ?? '';
$token    = trim($input['token']     ?? '');
$uid      = intval($input['userId']  ?? 0);
$email    = trim($input['userEmail'] ?? '');
$userName = trim($input['userName']  ?? '');

function resolveUser($pdo, $token, $uid, $email, $userName) {
    if ($token) {
        try {
            $s = $pdo->prepare("SELECT id FROM users WHERE token = ? AND token_expires > NOW()");
            $s->execute([$token]);
            if ($r = $s->fetch()) return $r['id'];
        } catch (Exception $e) {}
        try {
            $s = $pdo->prepare("SELECT id FROM users WHERE token = ?");
            $s->execute([$token]);
            if ($r = $s->fetch()) return $r['id'];
        } catch (Exception $e) {}
    }
    if ($uid > 0) {
        try {
            $s = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $s->execute([$uid]);
            if ($r = $s->fetch()) return $r['id'];
        } catch (Exception $e) {}
    }
    if ($email) {
        try {
            $s = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $s->execute([$email]);
            if ($r = $s->fetch()) return $r['id'];
        } catch (Exception $e) {}
    }
    if ($userName) {
        $fn = trim(explode(' ', $userName)[0]);
        if ($fn) {
            try {
                $s = $pdo->prepare("SELECT id FROM users WHERE first_name = ? LIMIT 1");
                $s->execute([$fn]);
                if ($r = $s->fetch()) return $r['id'];
            } catch (Exception $e) {}
        }
    }
    return null;
}

$user_id = resolveUser($pdo, $token, $uid, $email, $userName);

// ── SUBMIT REVIEW ─────────────────────────────────────────────────────────────
if ($action === 'submit') {
    $name   = trim($input['name']   ?? '');
    $review = trim($input['review'] ?? '');
    $rating = intval($input['rating'] ?? 5);

    if (!$name || !$review) {
        echo json_encode(['success' => false, 'message' => 'Name and review text are required']);
        exit;
    }
    if ($rating < 1 || $rating > 5) $rating = 5;

    // Get actual columns
    try {
        $cols = array_column($pdo->query("DESCRIBE reviews")->fetchAll(), 'Field');
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Table error: ' . $e->getMessage()]);
        exit;
    }

    // Find the right column names for name and review text
    $nameCol   = in_array('name', $cols)          ? 'name'
               : (in_array('reviewer_name', $cols) ? 'reviewer_name'
               : (in_array('user_name', $cols)     ? 'user_name' : null));
    $reviewCol = in_array('review', $cols)         ? 'review'
               : (in_array('review_text', $cols)   ? 'review_text'
               : (in_array('content', $cols)       ? 'content'
               : (in_array('comment', $cols)       ? 'comment' : null)));

    if (!$nameCol || !$reviewCol) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot find name/review columns. Columns found: ' . implode(', ', $cols)
        ]);
        exit;
    }

    $data = [];
    if (in_array('user_id', $cols) && $user_id) $data['user_id'] = $user_id;
    $data[$nameCol]   = $name;
    $data[$reviewCol] = $review;
    if (in_array('rating', $cols))     $data['rating']     = $rating;
    if (in_array('approved', $cols))   $data['approved']   = 0;
    if (in_array('status', $cols))     $data['status']     = 'pending';
    if (in_array('created_at', $cols)) $data['created_at'] = date('Y-m-d H:i:s');

    try {
        $fields       = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO reviews ($fields) VALUES ($placeholders)")->execute(array_values($data));
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $e->getMessage()]);
    }
    exit;
}

// ── GET APPROVED REVIEWS ──────────────────────────────────────────────────────
if ($action === 'get_approved') {
    try {
        // Try approved=1 first, fall back to status='approved'
        $cols = array_column($pdo->query("DESCRIBE reviews")->fetchAll(), 'Field');
        if (in_array('approved', $cols)) {
            $st = $pdo->query("SELECT * FROM reviews WHERE approved = 1 ORDER BY created_at DESC");
        } elseif (in_array('status', $cols)) {
            $st = $pdo->query("SELECT * FROM reviews WHERE status = 'approved' ORDER BY created_at DESC");
        } else {
            $st = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 20");
        }
        echo json_encode(['success' => true, 'reviews' => $st->fetchAll()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);