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
    echo json_encode(['success' => false, 'message' => 'DB failed: ' . $e->getMessage()]);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true) ?? [];
$action   = $_GET['action']      ?? $input['action']    ?? 'place';
$token    = trim($input['token']     ?? '');
$uid      = intval($input['userId']  ?? 0);
$email    = trim($input['userEmail'] ?? '');
$userName = trim($input['userName']  ?? '');

function resolveUser($pdo, $token, $uid, $email, $userName) {
    if ($token) {
        try { $s=$pdo->prepare("SELECT id FROM users WHERE token=? AND token_expires>NOW()"); $s->execute([$token]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){}
        try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){}
    }
    if ($uid > 0) { try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){} }
    if ($email) { try { $s=$pdo->prepare("SELECT id FROM users WHERE email=?"); $s->execute([$email]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){} }
    if ($userName) {
        $fn = trim(explode(' ', $userName)[0]);
        if ($fn) { try { $s=$pdo->prepare("SELECT id FROM users WHERE first_name=? LIMIT 1"); $s->execute([$fn]); if($r=$s->fetch()) return $r['id']; } catch(Exception $e){} }
    }
    return null;
}

$user_id = resolveUser($pdo, $token, $uid, $email, $userName);

if ($action === 'place') {
    if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Not authenticated']); exit; }

    $items      = $input['items']           ?? [];
    $order_type = trim($input['order_type'] ?? 'dine_in');
    $pay_method = trim($input['payment_method'] ?? 'cash');
    $subtotal   = floatval($input['subtotal']   ?? 0);
    $discount   = floatval($input['discount']   ?? 0);
    $gst        = floatval($input['gst']        ?? 0);
    $total      = floatval($input['total']      ?? 0);

    if (empty($items)) { echo json_encode(['success' => false, 'message' => 'Cart is empty']); exit; }
    if ($subtotal <= 0) { foreach ($items as $it) { $subtotal += floatval($it['price']??0) * intval($it['qty']??1); } }
    if ($total <= 0) $total = $subtotal - $discount + $gst;

    $pts_earned = intval($subtotal);
    $ref = 'ORD-' . strtoupper(substr(uniqid(), -6));

    $uRow = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $uRow->execute([$user_id]);
    $ud = $uRow->fetch();
    $cur_orders = intval($ud['total_orders'] ?? 0);
    $new_orders = $cur_orders + 1;
    $coupon_unlocked = ($new_orders % 5 === 0);

    $cols = array_column($pdo->query("DESCRIBE orders")->fetchAll(), 'Field');
    $data = [];
    if (in_array('order_ref',       $cols)) $data['order_ref']       = $ref;
    if (in_array('user_id',         $cols)) $data['user_id']         = $user_id;
    if (in_array('items_json',      $cols)) $data['items_json']      = json_encode($items);
    if (in_array('subtotal',        $cols)) $data['subtotal']        = $subtotal;
    if (in_array('discount_amt',    $cols)) $data['discount_amt']    = $discount;
    if (in_array('discount_pct',    $cols)) $data['discount_pct']    = 0;
    if (in_array('gst',             $cols)) $data['gst']             = $gst;
    if (in_array('total',           $cols)) $data['total']           = $total;
    if (in_array('points_earned',   $cols)) $data['points_earned']   = $pts_earned;
    if (in_array('payment_method',  $cols)) $data['payment_method']  = $pay_method;
    if (in_array('order_type',      $cols)) $data['order_type']      = $order_type;
    if (in_array('coupon_unlocked', $cols)) $data['coupon_unlocked'] = $coupon_unlocked ? 1 : 0;
    if (in_array('status',          $cols)) $data['status']          = 'confirmed';
    if (in_array('created_at',      $cols)) $data['created_at']      = date('Y-m-d H:i:s');

    try {
        $f = implode(', ', array_keys($data));
        $p = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO orders ($f) VALUES ($p)")->execute(array_values($data));

        $userCols = array_column($pdo->query("DESCRIBE users")->fetchAll(), 'Field');
        $ptsCol = in_array('brew_points', $userCols) ? 'brew_points' : 'total_pts';
        $pdo->prepare("UPDATE users SET $ptsCol = $ptsCol + ?, total_orders = total_orders + 1 WHERE id = ?")
            ->execute([$pts_earned, $user_id]);

        $newRow = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $newRow->execute([$user_id]);
        $nu = $newRow->fetch();
        $new_pts = intval($nu['brew_points'] ?? $nu['total_pts'] ?? 0);

        echo json_encode([
            'success'        => true,
            'order_id'       => $ref,
            'orderId'        => $ref,
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'total'          => $total,
            'pointsEarned'   => $pts_earned,
            'couponUnlocked' => $coupon_unlocked,
            'new_points'     => $new_pts,
            'newTotalPts'    => $new_pts,
            'newTotalOrders' => $new_orders,
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Order failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'history') {
    if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Not authenticated']); exit; }
    try {
        $st = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
        $st->execute([$user_id]);
        echo json_encode(['success' => true, 'orders' => $st->fetchAll()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);