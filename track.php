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
    echo json_encode(['success' => false, 'message' => 'DB failed: ' . $e->getMessage()]); exit;
}

// Read body once and merge GET params so both GET and POST work
$raw_input = file_get_contents('php://input');
$input  = json_decode($raw_input, true) ?? [];
// Allow action and ref via GET params too (for direct URL access)
if (!empty($_GET)) {
    foreach ($_GET as $k => $v) {
        if (!isset($input[$k])) $input[$k] = $v;
    }
}
$action = $input['action'] ?? '';

// Resolve user
$token  = trim($input['token'] ?? '');
$uid    = intval($input['userId'] ?? 0);
$email  = trim($input['userEmail'] ?? '');
$user_id = null;
if ($token) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){}
}
if (!$user_id && $uid>0) { try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){} }
if (!$user_id && $email) { try { $s=$pdo->prepare("SELECT id FROM users WHERE email=?"); $s->execute([$email]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){} }

// ── GET ORDER TRACKING STATUS ──────────────────────────────────────────────────
if ($action === 'order_status') {
    $ref = trim($input['ref'] ?? $_GET['ref'] ?? '');
    if (!$ref) { echo json_encode(['success' => false, 'message' => 'Order reference required']); exit; }

    try {
        $order = null;

        // Strategy 1: order_ref column (standard)
        try {
            $s = $pdo->prepare("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) as user_name FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.order_ref=?");
            $s->execute([$ref]); $order = $s->fetch() ?: null;
        } catch (Exception $e) {
            try { $s=$pdo->prepare("SELECT * FROM orders WHERE order_ref=?"); $s->execute([$ref]); $order=$s->fetch()?:null; } catch(Exception $e2){}
        }

        // Strategy 2: numeric id extracted from ref (e.g. ORD-FE8FC7 -> try as id fallback)
        if (!$order) {
            try {
                $s = $pdo->prepare("SELECT * FROM orders ORDER BY id DESC LIMIT 100");
                $s->execute();
                $rows = $s->fetchAll();
                foreach ($rows as $row) {
                    $colRef = $row['order_ref'] ?? $row['ref'] ?? $row['order_id'] ?? '';
                    if ($colRef === $ref) { $order = $row; break; }
                }
            } catch(Exception $e) {}
        }

        if (!$order) { echo json_encode(['success' => false, 'message' => 'Order not found: ' . $ref]); exit; }

        $created = strtotime($order['created_at']);
        $elapsed = time() - $created;
        $status  = $order['status'] ?? 'confirmed';

        $displayStatus = $status;
        $statusStep = 1;
        if ($status === 'confirmed' || $status === 'pending') {
            if ($elapsed < 120)      { $displayStatus = 'confirmed'; $statusStep = 1; }
            elseif ($elapsed < 360)  { $displayStatus = 'preparing'; $statusStep = 2; }
            elseif ($elapsed < 600)  { $displayStatus = 'ready';     $statusStep = 3; }
            else                     { $displayStatus = 'completed'; $statusStep = 4; }
        } elseif ($status === 'preparing') { $statusStep = 2; }
        elseif ($status === 'ready')       { $statusStep = 3; }
        elseif ($status === 'completed' || $status === 'delivered') { $statusStep = 4; }
        elseif ($status === 'cancelled')   { $statusStep = 0; }

        $items = [];
        $itemsRaw = $order['items_json'] ?? $order['items'] ?? '[]';
        try { $items = json_decode($itemsRaw, true) ?: []; } catch(Exception $e){}

        $total = $order['total'] ?? $order['total_amount'] ?? $order['subtotal'] ?? 0;
        $orderRef = $order['order_ref'] ?? $order['ref'] ?? $order['order_id'] ?? $ref;

        echo json_encode([
            'success' => true,
            'order'   => [
                'ref'          => $orderRef,
                'status'       => $displayStatus,
                'statusStep'   => $statusStep,
                'items'        => $items,
                'total'        => $total,
                'order_type'   => $order['order_type'] ?? 'dine_in',
                'created_at'   => $order['created_at'],
                'elapsed_mins' => round($elapsed / 60),
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── GET UPCOMING RESERVATIONS (for reminders) ──────────────────────────────────
if ($action === 'upcoming_reservations') {
    if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Not authenticated']); exit; }
    try {
        // Get reservations in the next 24 hours
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE user_id=? AND reservation_date >= CURDATE() ORDER BY reservation_date ASC, reservation_time ASC LIMIT 5");
        $stmt->execute([$user_id]);
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'reservations' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── GET AVAILABLE TIME SLOTS ───────────────────────────────────────────────────
if ($action === 'available_slots') {
    $date = trim($_GET['date'] ?? $input['date'] ?? '');
    if (!$date) { echo json_encode(['success' => false, 'message' => 'Date required']); exit; }

    try {
        // Detect which column names this DB uses
        $resCols = array_column($pdo->query("DESCRIBE reservations")->fetchAll(), 'Field');
        $dateCol = in_array('reservation_date', $resCols) ? 'reservation_date' : 'date';
        $timeCol = in_array('reservation_time', $resCols) ? 'reservation_time' : 'time';

        // Count reservations per time slot on that date
        $stmt = $pdo->prepare("SELECT $timeCol as slot_time, COUNT(*) as cnt FROM reservations WHERE $dateCol=? AND (status IS NULL OR status != 'cancelled') GROUP BY $timeCol");
        $stmt->execute([$date]);
        $booked = [];
        foreach ($stmt->fetchAll() as $r) {
            $booked[$r['slot_time']] = intval($r['cnt']);
        }

        // All available slots (capacity: 5 reservations per slot)
        $allSlots = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'];
        $capacity = 5;

        $slots = [];
        foreach ($allSlots as $slot) {
            $taken = $booked[$slot] ?? 0;
            $remaining = $capacity - $taken;
            $slots[] = [
                'time'      => $slot,
                'display'   => date('g:i A', strtotime($slot)),
                'available' => $remaining > 0,
                'remaining' => max(0, $remaining),
                'status'    => $remaining <= 0 ? 'full' : ($remaining <= 2 ? 'almost_full' : 'available'),
            ];
        }

        echo json_encode(['success' => true, 'slots' => $slots, 'date' => $date]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── POST-VISIT FEEDBACK ────────────────────────────────────────────────────────
if ($action === 'post_feedback') {
    if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Not authenticated']); exit; }

    $order_ref = trim($input['orderRef'] ?? '');
    $rating    = intval($input['rating'] ?? 5);
    $feedback  = trim($input['feedback'] ?? '');
    $tags      = $input['tags'] ?? [];

    if ($rating < 1 || $rating > 5) $rating = 5;

    try {
        // Insert as a review with auto-approve for quick feedback
        $cols = array_column($pdo->query("DESCRIBE reviews")->fetchAll(), 'Field');
        $nameCol   = in_array('name', $cols) ? 'name' : (in_array('reviewer_name', $cols) ? 'reviewer_name' : null);
        $reviewCol = in_array('review', $cols) ? 'review' : (in_array('review_text', $cols) ? 'review_text' : (in_array('comment', $cols) ? 'comment' : null));

        // Get user name
        $uRow = $pdo->prepare("SELECT * FROM users WHERE id=?");
        $uRow->execute([$user_id]);
        $u = $uRow->fetch();
        $uname = ($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '');
        $feedbackText = $feedback ?: 'Quick rating after visit.';
        if (!empty($tags)) $feedbackText .= ' [' . implode(', ', $tags) . ']';

        if ($nameCol && $reviewCol) {
            $data = [];
            if (in_array('user_id', $cols)) $data['user_id'] = $user_id;
            $data[$nameCol]   = trim($uname) ?: 'Anonymous';
            $data[$reviewCol] = $feedbackText;
            if (in_array('rating', $cols))     $data['rating']     = $rating;
            if (in_array('approved', $cols))   $data['approved']   = 1; // auto-approve quick feedback
            if (in_array('status', $cols))     $data['status']     = 'approved';
            if (in_array('created_at', $cols)) $data['created_at'] = date('Y-m-d H:i:s');

            $f = implode(', ', array_keys($data));
            $p = implode(', ', array_fill(0, count($data), '?'));
            $pdo->prepare("INSERT INTO reviews ($f) VALUES ($p)")->execute(array_values($data));
        }

        // Award 10 bonus points for quick feedback
        try {
            $pdo->prepare("UPDATE users SET brew_points=brew_points+10 WHERE id=?")->execute([$user_id]);
        } catch(Exception $e){}

        echo json_encode(['success' => true, 'message' => 'Thank you for your feedback! +10 Brew Points earned.', 'pointsEarned' => 10]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);