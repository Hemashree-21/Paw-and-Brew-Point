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

$input = json_decode(file_get_contents('php://input'), true) ?? [];
foreach ($_GET as $k => $v) { if (!isset($input[$k])) $input[$k] = $v; }

$action   = $input['action']    ?? '';
$token    = trim($input['token']     ?? '');
$uid      = intval($input['userId']  ?? 0);
$email    = trim($input['userEmail'] ?? '');
$userName = trim($input['userName']  ?? '');

// ── Get actual column names ───────────────────────────────────────────────────
function getResCols($pdo) {
    try { return array_column($pdo->query("DESCRIBE reservations")->fetchAll(), 'Field'); }
    catch(Exception $e) { return []; }
}

// ── Resolve user_id ───────────────────────────────────────────────────────────
function resolveUser($pdo, $token, $uid, $email, $userName) {
    if ($token) {
        try { $s=$pdo->prepare("SELECT id FROM users WHERE token=? AND token_expires>NOW()"); $s->execute([$token]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){}
        try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){}
    }
    if ($uid > 0) { try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){} }
    if ($email)   { try { $s=$pdo->prepare("SELECT id FROM users WHERE email=?"); $s->execute([$email]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){} }
    if ($userName) {
        $parts = explode(' ', trim($userName));
        $fn = $parts[0]; $ln = count($parts) > 1 ? end($parts) : '';
        try {
            if ($ln) { $s=$pdo->prepare("SELECT id FROM users WHERE first_name=? AND last_name=? LIMIT 1"); $s->execute([$fn,$ln]); if($r=$s->fetch()) return $r['id']; }
            $s=$pdo->prepare("SELECT id FROM users WHERE first_name=? LIMIT 1"); $s->execute([$fn]); if($r=$s->fetch()) return $r['id'];
        } catch(Exception $e){}
    }
    return null;
}

// ── Normalize: map YOUR actual DB columns → standard frontend keys ────────────
// YOUR DB columns: res_date, res_time, num_people, num_dogs
function normalizeRow($r) {
    // Date: res_date → reservation_date
    if (empty($r['reservation_date'])) {
        $r['reservation_date'] = $r['res_date'] ?? $r['date'] ?? $r['reservation_date'] ?? '';
    }
    // Time: res_time → reservation_time
    if (empty($r['reservation_time'])) {
        $r['reservation_time'] = $r['res_time'] ?? $r['time'] ?? $r['reservation_time'] ?? '';
    }
    // Guests: num_people → guest_count
    if (!isset($r['guest_count']) || $r['guest_count'] === null || $r['guest_count'] === '') {
        $r['guest_count'] = $r['num_people'] ?? $r['guests'] ?? $r['guest_count'] ?? 2;
    }
    $r['guest_count'] = intval($r['guest_count']) ?: 2;
    // Dogs: num_dogs → dog_count
    if (!isset($r['dog_count']) || $r['dog_count'] === null || $r['dog_count'] === '') {
        $r['dog_count'] = $r['num_dogs'] ?? $r['dogs'] ?? $r['dog_count'] ?? 0;
    }
    $r['dog_count'] = intval($r['dog_count']);
    return $r;
}

$user_id = resolveUser($pdo, $token, $uid, $email, $userName);

// ── DEBUG ─────────────────────────────────────────────────────────────────────
if ($action === 'debug_cols') {
    $cols = getResCols($pdo);
    try { $sample = $pdo->query("SELECT * FROM reservations ORDER BY id DESC LIMIT 3")->fetchAll(); }
    catch(Exception $e) { $sample = []; }
    echo json_encode(['columns'=>$cols,'sample'=>$sample,'user_id'=>$user_id,'token'=>$token?substr($token,0,8).'...':'none','uid'=>$uid,'email'=>$email,'name'=>$userName], JSON_PRETTY_PRINT);
    exit;
}

// ── AVAILABLE SLOTS ───────────────────────────────────────────────────────────
if ($action === 'available_slots') {
    $date = trim($input['date'] ?? '');
    if (!$date) { echo json_encode(['success'=>false,'message'=>'Date required']); exit; }
    try {
        $cols = getResCols($pdo);
        // Pick correct column names
        $dateCol = in_array('res_date',$cols) ? 'res_date' : (in_array('reservation_date',$cols) ? 'reservation_date' : 'date');
        $timeCol = in_array('res_time',$cols) ? 'res_time' : (in_array('reservation_time',$cols) ? 'reservation_time' : 'time');
        $stmt = $pdo->prepare("SELECT $timeCol as t, COUNT(*) as cnt FROM reservations WHERE $dateCol=? AND (status IS NULL OR status!='cancelled') GROUP BY $timeCol");
        $stmt->execute([$date]);
        $booked = [];
        foreach ($stmt->fetchAll() as $r) $booked[$r['t']] = intval($r['cnt']);
        echo json_encode(['success'=>true,'booked'=>$booked,'date'=>$date]);
    } catch(Exception $e) {
        echo json_encode(['success'=>true,'booked'=>[],'date'=>$date]);
    }
    exit;
}

// ── RESERVE ───────────────────────────────────────────────────────────────────
if ($action === 'reserve') {
    $first_name = trim($input['first_name'] ?? '');
    $last_name  = trim($input['last_name']  ?? '');
    $phone      = trim($input['phone']      ?? '');
    $date       = trim($input['reservation_date'] ?? $input['res_date'] ?? '');
    $time       = trim($input['reservation_time'] ?? $input['res_time'] ?? '');
    $guests     = intval($input['guest_count'] ?? $input['num_people'] ?? 2);
    $dogs       = intval($input['dog_count']   ?? $input['num_dogs']   ?? 0);
    $notes      = trim($input['special_requests'] ?? $input['notes'] ?? '');

    if (!$first_name || !$date || !$time) {
        echo json_encode(['success'=>false,'message'=>'First name, date, and time are required']); exit;
    }

    try {
        $cols = getResCols($pdo);
        $data = [];

        if (in_array('user_id',$cols) && $user_id)    $data['user_id']    = $user_id;
        if (in_array('first_name',$cols))              $data['first_name'] = $first_name;
        if (in_array('last_name',$cols))               $data['last_name']  = $last_name;
        if (in_array('phone',$cols))                   $data['phone']      = $phone;

        // Date — write to whichever column exists (res_date is YOUR column)
        if (in_array('res_date',$cols))                $data['res_date']         = $date;
        if (in_array('reservation_date',$cols))        $data['reservation_date'] = $date;
        if (in_array('date',$cols))                    $data['date']             = $date;

        // Time
        if (in_array('res_time',$cols))                $data['res_time']         = $time;
        if (in_array('reservation_time',$cols))        $data['reservation_time'] = $time;
        if (in_array('time',$cols))                    $data['time']             = $time;

        // Guests — num_people is YOUR column
        if (in_array('num_people',$cols))              $data['num_people']  = $guests;
        if (in_array('guest_count',$cols))             $data['guest_count'] = $guests;
        if (in_array('guests',$cols))                  $data['guests']      = $guests;

        // Dogs — num_dogs is YOUR column
        if (in_array('num_dogs',$cols))                $data['num_dogs']    = $dogs;
        if (in_array('dog_count',$cols))               $data['dog_count']   = $dogs;
        if (in_array('dogs',$cols))                    $data['dogs']        = $dogs;

        // Notes
        if (in_array('special_requests',$cols))        $data['special_requests'] = $notes;
        if (in_array('notes',$cols))                   $data['notes']            = $notes;

        if (in_array('res_ref',$cols))    $data['res_ref']    = 'RES-'.strtoupper(substr(md5(uniqid(rand(),true)),0,6));
        if (in_array('status',$cols))     $data['status']     = 'pending';
        if (in_array('created_at',$cols)) $data['created_at'] = date('Y-m-d H:i:s');

        $fields = implode(', ', array_keys($data));
        $ph     = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO reservations ($fields) VALUES ($ph)")->execute(array_values($data));
        $id = $pdo->lastInsertId();
        echo json_encode(['success'=>true,'id'=>$id,'ref'=>$data['res_ref']??('RES-'.$id)]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false,'message'=>'Insert failed: '.$e->getMessage()]);
    }
    exit;
}

// ── MY RESERVATIONS ───────────────────────────────────────────────────────────
if ($action === 'my_reservations') {
    try {
        $cols  = getResCols($pdo);
        $rows  = [];
        $debug = ['user_id'=>$user_id, 'email'=>$email, 'name'=>$userName, 'cols'=>$cols];

        // Strategy 1: by user_id
        if ($user_id && in_array('user_id', $cols)) {
            $st = $pdo->prepare("SELECT * FROM reservations WHERE user_id=? ORDER BY id DESC");
            $st->execute([$user_id]);
            $rows = $st->fetchAll();
            $debug['s1'] = count($rows).' rows';
        }

        // Strategy 2: by phone from user record
        if (empty($rows) && $user_id) {
            try {
                $uRow = $pdo->prepare("SELECT * FROM users WHERE id=?");
                $uRow->execute([$user_id]); $u = $uRow->fetch();
                $ph = trim($u['phone'] ?? $u['mobile'] ?? '');
                if ($ph && in_array('phone', $cols)) {
                    $st = $pdo->prepare("SELECT * FROM reservations WHERE phone=? ORDER BY id DESC");
                    $st->execute([$ph]); $rows = $st->fetchAll();
                    $debug['s2'] = count($rows).' rows by phone='.$ph;
                }
            } catch(Exception $e) { $debug['s2_err'] = $e->getMessage(); }
        }

        // Strategy 3: by email
        if (empty($rows) && $email && in_array('email', $cols)) {
            $st = $pdo->prepare("SELECT * FROM reservations WHERE email=? ORDER BY id DESC");
            $st->execute([$email]); $rows = $st->fetchAll();
            $debug['s3'] = count($rows).' rows';
        }

        // Strategy 4: by first_name + last_name
        if (empty($rows) && $userName) {
            $parts = explode(' ', trim($userName));
            $fn = $parts[0]; $ln = count($parts) > 1 ? end($parts) : '';
            if ($fn && in_array('first_name', $cols)) {
                if ($ln && in_array('last_name', $cols)) {
                    $st = $pdo->prepare("SELECT * FROM reservations WHERE first_name=? AND last_name=? ORDER BY id DESC");
                    $st->execute([$fn,$ln]); $rows = $st->fetchAll();
                    $debug['s4a'] = count($rows).' rows fn+ln';
                }
                if (empty($rows)) {
                    $st = $pdo->prepare("SELECT * FROM reservations WHERE first_name=? ORDER BY id DESC");
                    $st->execute([$fn]); $rows = $st->fetchAll();
                    $debug['s4b'] = count($rows).' rows fn='.$fn;
                }
            }
        }

        $rows = array_map('normalizeRow', $rows);
        echo json_encode(['success'=>true,'reservations'=>$rows,'_debug'=>$debug]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── UPDATE RESERVATION ────────────────────────────────────────────────────────
if ($action === 'update_reservation') {
    $id     = intval($input['id'] ?? 0);
    $date   = trim($input['reservation_date'] ?? $input['res_date'] ?? '');
    $time   = trim($input['reservation_time'] ?? $input['res_time'] ?? '');
    $guests = isset($input['guest_count']) ? intval($input['guest_count']) : (isset($input['num_people']) ? intval($input['num_people']) : null);
    $dogs   = isset($input['dog_count'])   ? intval($input['dog_count'])   : (isset($input['num_dogs'])   ? intval($input['num_dogs'])   : null);
    $status = trim($input['status'] ?? '');

    if (!$id) { echo json_encode(['success'=>false,'message'=>'ID required']); exit; }

    try {
        $cols = getResCols($pdo); $sets = []; $vals = [];

        if ($date) {
            if (in_array('res_date',$cols))         { $sets[]='res_date=?';         $vals[]=$date; }
            if (in_array('reservation_date',$cols)) { $sets[]='reservation_date=?'; $vals[]=$date; }
            if (in_array('date',$cols))             { $sets[]='date=?';             $vals[]=$date; }
        }
        if ($time) {
            if (in_array('res_time',$cols))         { $sets[]='res_time=?';         $vals[]=$time; }
            if (in_array('reservation_time',$cols)) { $sets[]='reservation_time=?'; $vals[]=$time; }
            if (in_array('time',$cols))             { $sets[]='time=?';             $vals[]=$time; }
        }
        if ($guests !== null) {
            if (in_array('num_people',$cols))  { $sets[]='num_people=?';  $vals[]=$guests; }
            if (in_array('guest_count',$cols)) { $sets[]='guest_count=?'; $vals[]=$guests; }
            if (in_array('guests',$cols))      { $sets[]='guests=?';      $vals[]=$guests; }
        }
        if ($dogs !== null) {
            if (in_array('num_dogs',$cols))  { $sets[]='num_dogs=?';  $vals[]=$dogs; }
            if (in_array('dog_count',$cols)) { $sets[]='dog_count=?'; $vals[]=$dogs; }
            if (in_array('dogs',$cols))      { $sets[]='dogs=?';      $vals[]=$dogs; }
        }
        if ($status && in_array('status',$cols)) { $sets[]='status=?'; $vals[]=$status; }

        if (empty($sets)) {
            echo json_encode(['success'=>false,'message'=>'Nothing to update. Cols: '.implode(',',$cols)]); exit;
        }
        $vals[] = $id;
        $pdo->prepare("UPDATE reservations SET ".implode(',',$sets)." WHERE id=?")->execute($vals);
        echo json_encode(['success'=>true,'updated'=>$sets]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action: '.$action]);