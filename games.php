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
// IMPORTANT: read action from GET *or* POST body (boardgames.html passes it in the URL)
$action   = $_GET['action']      ?? $input['action']    ?? 'book';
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

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated — please sign out and sign in again']);
    exit;
}

// ── BOOK ──────────────────────────────────────────────────────────────────────
if ($action === 'book') {
    $game  = trim($input['gameName']  ?? '');
    $emoji = trim($input['gameEmoji'] ?? '🎲');
    $date  = trim($input['date']      ?? '');
    $slot  = trim($input['timeSlot']  ?? '');
    $play  = trim($input['players']   ?? '2');
    $dur   = intval($input['duration'] ?? 1);
    $notes = trim($input['notes']     ?? '');

    if (!$game || !$date || !$slot) {
        echo json_encode(['success' => false, 'message' => 'Game name, date, and time slot are required']);
        exit;
    }
    if ($dur < 1 || $dur > 3) $dur = 1;

    $amount = $dur * 60;
    $ref    = 'GAME-' . rand(1000, 9999);

    try {
        $cols = array_column($pdo->query("DESCRIBE game_bookings")->fetchAll(), 'Field');
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Table error: ' . $e->getMessage()]);
        exit;
    }

    $data = [];
    if (in_array('booking_ref', $cols))  $data['booking_ref']  = $ref;
    if (in_array('ref', $cols))          $data['ref']          = $ref;
    if (in_array('user_id', $cols))      $data['user_id']      = $user_id;
    if (in_array('game_name', $cols))    $data['game_name']    = $game;
    if (in_array('game', $cols))         $data['game']         = $game;
    if (in_array('game_emoji', $cols))   $data['game_emoji']   = $emoji;
    if (in_array('book_date', $cols))    $data['book_date']    = $date;
    if (in_array('date', $cols))         $data['date']         = $date;
    if (in_array('time_slot', $cols))    $data['time_slot']    = $slot;
    if (in_array('slot', $cols))         $data['slot']         = $slot;
    if (in_array('num_players', $cols))  $data['num_players']  = $play;
    if (in_array('players', $cols))      $data['players']      = $play;
    if (in_array('duration_hrs', $cols)) $data['duration_hrs'] = $dur;
    if (in_array('duration', $cols))     $data['duration']     = $dur;
    if (in_array('amount', $cols))       $data['amount']       = $amount;
    if (in_array('notes', $cols))        $data['notes']        = $notes;
    if (in_array('status', $cols))       $data['status']       = 'confirmed';
    if (in_array('created_at', $cols))   $data['created_at']   = date('Y-m-d H:i:s');

    if (empty($data)) {
        echo json_encode(['success' => false, 'message' => 'No matching columns in game_bookings. Columns: ' . implode(', ', $cols)]);
        exit;
    }

    try {
        $fields       = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO game_bookings ($fields) VALUES ($placeholders)")->execute(array_values($data));
        echo json_encode([
            'success' => true,
            'data'    => [
                'ref'      => $ref,
                'game'     => $game,
                'date'     => $date,
                'slot'     => $slot,
                'duration' => $dur,
                'amount'   => $amount,
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $e->getMessage()]);
    }
    exit;
}

// ── LIST ──────────────────────────────────────────────────────────────────────
if ($action === 'list') {
    try {
        $st = $pdo->prepare("SELECT * FROM game_bookings WHERE user_id = ? ORDER BY created_at DESC");
        $st->execute([$user_id]);
        echo json_encode(['success' => true, 'data' => ['bookings' => $st->fetchAll()]]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);