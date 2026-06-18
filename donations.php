<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'DB failed: '.$e->getMessage()]); exit;
}

// Ensure user_id column exists in donations table for profile linking
try { $pdo->exec("ALTER TABLE donations ADD COLUMN user_id INT DEFAULT NULL"); } catch(Exception $e){}

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? 'donate';

// Resolve logged-in user from token / userId / email
$token    = trim($input['token']     ?? '');
$uid      = intval($input['userId']  ?? 0);
$userEmail= trim($input['userEmail'] ?? '');
$userName = trim($input['userName']  ?? '');
$user_id  = null;

if ($token) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE token=? AND token_expires>NOW()"); $s->execute([$token]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){}
    if (!$user_id) { try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){} }
}
if (!$user_id && $uid>0) { try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){} }
if (!$user_id && $userEmail) { try { $s=$pdo->prepare("SELECT id FROM users WHERE email=?"); $s->execute([$userEmail]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){} }

// ── DONATE ────────────────────────────────────────────────────────────────────
if ($action === 'donate') {
    $name   = trim($input['donorName']     ?? '');
    $email  = trim($input['donorEmail']    ?? '');
    $amount = floatval($input['amount']    ?? 0);
    $pay    = trim($input['paymentMethod'] ?? 'upi');
    $msg    = trim($input['message']       ?? '');

    if (!$name)                                      { echo json_encode(['success'=>false,'message'=>'Donor name required']); exit; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  { echo json_encode(['success'=>false,'message'=>'Valid email required']); exit; }
    if ($amount < 10)                                { echo json_encode(['success'=>false,'message'=>'Minimum donation is ₹10']); exit; }

    // If not resolved by token, try matching by donor email
    if (!$user_id && $email) {
        try { $s=$pdo->prepare("SELECT id FROM users WHERE email=?"); $s->execute([$email]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){}
    }

    $ref  = 'DON-' . rand(10000, 99999);
    $cols = array_column($pdo->query("DESCRIBE donations")->fetchAll(), 'Field');
    $data = [];
    if (in_array('donation_ref',   $cols)) $data['donation_ref']   = $ref;
    if (in_array('ref',            $cols)) $data['ref']            = $ref;
    if ($user_id && in_array('user_id', $cols)) $data['user_id']   = $user_id;
    if (in_array('donor_name',     $cols)) $data['donor_name']     = $name;
    if (in_array('name',           $cols)) $data['name']           = $name;
    if (in_array('donor_email',    $cols)) $data['donor_email']    = $email;
    if (in_array('email',          $cols)) $data['email']          = $email;
    if (in_array('amount',         $cols)) $data['amount']         = $amount;
    if (in_array('payment_method', $cols)) $data['payment_method'] = $pay;
    if (in_array('message',        $cols)) $data['message']        = $msg;
    if (in_array('status',         $cols)) $data['status']         = 'completed';
    if (in_array('created_at',     $cols)) $data['created_at']     = date('Y-m-d H:i:s');

    try {
        $f = implode(', ', array_keys($data));
        $p = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO donations ($f) VALUES ($p)")->execute(array_values($data));
        echo json_encode(['success'=>true,'data'=>['ref'=>$ref,'amount'=>$amount,'name'=>$name],'message'=>'Donation received!']);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>'Insert failed: '.$e->getMessage()]);
    }
    exit;
}

// ── MY DONATIONS — for profile history ───────────────────────────────────────
if ($action === 'my_donations') {
    $cols = array_column($pdo->query("DESCRIBE donations")->fetchAll(), 'Field');
    try {
        if ($user_id && in_array('user_id', $cols)) {
            $st = $pdo->prepare("SELECT * FROM donations WHERE user_id=? ORDER BY created_at DESC LIMIT 30");
            $st->execute([$user_id]);
        } elseif ($userEmail) {
            $ec = in_array('donor_email',$cols) ? 'donor_email' : 'email';
            $st = $pdo->prepare("SELECT * FROM donations WHERE $ec=? ORDER BY created_at DESC LIMIT 30");
            $st->execute([$userEmail]);
        } else {
            echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit;
        }
        echo json_encode(['success'=>true,'donations'=>$st->fetchAll()]);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── STATS ─────────────────────────────────────────────────────────────────────
if ($action === 'stats') {
    try {
        $row = $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM donations WHERE status='completed'")->fetch();
        echo json_encode(['success'=>true,'count'=>intval($row['cnt']),'total'=>floatval($row['total'])]);
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action: '.$action]);