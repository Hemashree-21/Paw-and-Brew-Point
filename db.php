<?php
// ── DB CONFIG ─────────────────────────────────────────────
// Edit these values to match your XAMPP MySQL setup
define('DB_HOST',   'localhost');
define('DB_NAME',   'pawbrew');
define('DB_USER',   'root');       // default XAMPP user
define('DB_PASS',   '');           // default XAMPP password (empty)
define('DB_CHARSET','utf8mb4');

// ── PDO CONNECTION ────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
    return $pdo;
}

// ── CORS + JSON HEADERS ───────────────────────────────────
function setHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
}

// ── JSON RESPONSE HELPERS ─────────────────────────────────
function ok(array $data = [], string $msg = 'ok'): void {
    echo json_encode(['success' => true, 'message' => $msg, 'data' => $data]);
    exit;
}
function fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// ── READ JSON BODY ────────────────────────────────────────
function body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

// ── SESSION-BASED AUTH ────────────────────────────────────
function startSess(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['samesite' => 'Lax', 'httponly' => true]);
        session_start();
    }
}
function authedUser(): ?array {
    startSess();
    return $_SESSION['pb_user'] ?? null;
}
function requireAuth(): array {
    $u = authedUser();
    if (!$u) fail('Not authenticated — please sign in', 401);
    return $u;
}

// ── TIER DISCOUNT ─────────────────────────────────────────
function tierDiscount(int $pts): float {
    if ($pts >= 2000) return 0.15;
    if ($pts >= 1000) return 0.10;
    if ($pts >= 500)  return 0.05;
    return 0.0;
}
