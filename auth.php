<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

// ── DB CONNECTION ─────────────────────────────────────────────────────────────
try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

// ── READ JSON BODY (pbFetch sends JSON, not form data) ────────────────────────
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? $_POST['action'] ?? '';

// ── REGISTER ──────────────────────────────────────────────────────────────────
if ($action === 'register') {
    $first_name = trim($input['first_name'] ?? '');
    $last_name  = trim($input['last_name']  ?? '');
    $email      = strtolower(trim($input['email']    ?? ''));
    $phone      = trim($input['phone']      ?? '');
    $password   = $input['password']        ?? '';
    $dog_name   = trim($input['dog_name']   ?? '');
    $dog_breed  = trim($input['dog_breed']  ?? '');

    if (!$first_name || !$last_name || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    if (!str_contains($email, '@gmail.com')) {
        echo json_encode(['success' => false, 'message' => 'Only Gmail accounts are allowed']);
        exit;
    }
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }

    // Check duplicate email
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered. Please sign in.']);
        exit;
    }

    $hash  = password_hash($password, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

    // Get actual columns to insert only what exists
    $cols = array_column($pdo->query("DESCRIBE users")->fetchAll(), 'Field');

    $data = [];
    if (in_array('first_name',   $cols)) $data['first_name']   = $first_name;
    if (in_array('last_name',    $cols)) $data['last_name']     = $last_name;
    if (in_array('email',        $cols)) $data['email']         = $email;
    if (in_array('phone',        $cols)) $data['phone']         = $phone;
    if (in_array('password',     $cols)) $data['password']      = $hash;
    if (in_array('password_hash',$cols)) $data['password_hash'] = $hash;
    if (in_array('dog_name',     $cols)) $data['dog_name']      = $dog_name;
    if (in_array('dog_breed',    $cols)) $data['dog_breed']     = $dog_breed;
    if (in_array('token',        $cols)) $data['token']         = $token;
    if (in_array('token_expires',$cols)) $data['token_expires'] = $expires;
    if (in_array('brew_points',  $cols)) $data['brew_points']   = 0;
    if (in_array('total_orders', $cols)) $data['total_orders']  = 0;
    if (in_array('created_at',   $cols)) $data['created_at']    = date('Y-m-d H:i:s');

    try {
        $fields       = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO users ($fields) VALUES ($placeholders)")->execute(array_values($data));
        $user_id = $pdo->lastInsertId();
        echo json_encode([
            'success' => true,
            'token'   => $token,
            'user_id' => $user_id,
            'user'    => [
                'id'          => $user_id,
                'first_name'  => $first_name,
                'last_name'   => $last_name,
                'email'       => $email,
                'phone'       => $phone,
                'dog_name'    => $dog_name,
                'dog_breed'   => $dog_breed,
                'brew_points' => 0,
                'total_orders'=> 0,
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
    }
    exit;
}

// ── LOGIN ─────────────────────────────────────────────────────────────────────
if ($action === 'login') {
    $email    = strtolower(trim($input['email']    ?? ''));
    $password = $input['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        exit;
    }

    // Find user — check both password and password_hash columns
    $cols = array_column($pdo->query("DESCRIBE users")->fetchAll(), 'Field');
    $pwCol = in_array('password', $cols) ? 'password' : (in_array('password_hash', $cols) ? 'password_hash' : null);

    if (!$pwCol) {
        echo json_encode(['success' => false, 'message' => 'Password column not found in users table']);
        exit;
    }

    $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'No account found with this email']);
        exit;
    }

    if (!password_verify($password, $user[$pwCol])) {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
        exit;
    }

    // Generate fresh token and save it
    $token   = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

    // Always save token — try with expiry first, fallback to token-only
    try {
        if (in_array('token', $cols) && in_array('token_expires', $cols)) {
            $pdo->prepare("UPDATE users SET token = ?, token_expires = ? WHERE id = ?")
                ->execute([$token, $expires, $user['id']]);
        } elseif (in_array('token', $cols)) {
            $pdo->prepare("UPDATE users SET token = ? WHERE id = ?")
                ->execute([$token, $user['id']]);
        }
    } catch (Exception $te) { /* ignore */ }

    echo json_encode([
        'success' => true,
        'token'   => $token,
        'user'    => [
            'id'          => $user['id'],
            'first_name'  => $user['first_name']  ?? '',
            'last_name'   => $user['last_name']   ?? '',
            'email'       => $user['email']       ?? '',
            'phone'       => $user['phone']       ?? '',
            'dog_name'    => $user['dog_name']    ?? '',
            'dog_breed'   => $user['dog_breed']   ?? '',
            'brew_points' => $user['brew_points'] ?? 0,
            'total_orders'=> $user['total_orders']?? 0,
        ]
    ]);
    exit;
}

// ── GET USER ──────────────────────────────────────────────────────────────────
if ($action === 'get_user') {
    $token = trim($input['token'] ?? '');
    if (!$token) { echo json_encode(['success' => false, 'message' => 'No token']); exit; }
    $st = $pdo->prepare("SELECT * FROM users WHERE token = ? AND token_expires > NOW()");
    $st->execute([$token]);
    $user = $st->fetch();
    if (!$user) { echo json_encode(['success' => false, 'message' => 'Invalid or expired token']); exit; }
    echo json_encode(['success' => true, 'user' => [
        'id'          => $user['id'],
        'first_name'  => $user['first_name']  ?? '',
        'last_name'   => $user['last_name']   ?? '',
        'email'       => $user['email']       ?? '',
        'phone'       => $user['phone']       ?? '',
        'dog_name'    => $user['dog_name']    ?? '',
        'dog_breed'   => $user['dog_breed']   ?? '',
        'brew_points' => $user['brew_points'] ?? 0,
        'total_orders'=> $user['total_orders']?? 0,
    ]]);
    exit;
}


// ── ME — fresh user data for profile page ────────────────────────────────────
if ($action === 'me') {
    $tkn  = trim($input['token']     ?? '');
    $uid2 = intval($input['userId']  ?? 0);
    $em2  = trim($input['userEmail'] ?? '');
    $user = null;
    if ($tkn) {
        try { $s=$pdo->prepare("SELECT * FROM users WHERE token=? AND token_expires>NOW()"); $s->execute([$tkn]); $r=$s->fetch(); if($r) $user=$r; } catch(Exception $e){}
        if (!$user) { try { $s=$pdo->prepare("SELECT * FROM users WHERE token=?"); $s->execute([$tkn]); $r=$s->fetch(); if($r) $user=$r; } catch(Exception $e){} }
    }
    if (!$user && $uid2>0) { try { $s=$pdo->prepare("SELECT * FROM users WHERE id=?"); $s->execute([$uid2]); $r=$s->fetch(); if($r) $user=$r; } catch(Exception $e){} }
    if (!$user && $em2)    { try { $s=$pdo->prepare("SELECT * FROM users WHERE email=?"); $s->execute([$em2]);  $r=$s->fetch(); if($r) $user=$r; } catch(Exception $e){} }
    if (!$user) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit; }
    $pts = intval($user['brew_points'] ?? $user['total_pts'] ?? 0);
    echo json_encode(['success'=>true,'data'=>[
        'userName'    => trim(($user['first_name']??'').' '.($user['last_name']??'')),
        'email'       => $user['email']       ?? '',
        'phone'       => $user['phone']        ?? '',
        'dogName'     => $user['dog_name']     ?? '',
        'dogBreed'    => $user['dog_breed']    ?? '',
        'totalPts'    => $pts,
        'totalOrders' => intval($user['total_orders'] ?? 0),
        'joinedDate'  => isset($user['created_at']) ? date('M Y', strtotime($user['created_at'])) : '2025',
    ]]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);