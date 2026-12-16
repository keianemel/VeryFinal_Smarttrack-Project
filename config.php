<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

const DB_HOST = 'sql306.infinityfree.com';
const DB_NAME = 'if0_43686338_SmartTract';
const DB_USER = 'if0_43686338';
const DB_PASS = 'surayaadso';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function respond(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function action(): string { return (string)($_GET['action'] ?? ''); }
function method(): string { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'); }
function input(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}
function require_login(): void {
    if (empty($_SESSION['user_id']) || empty($_SESSION['store_id'])) {
        respond(['success' => false, 'message' => 'Please sign in to continue.'], 401);
    }
}
function store_id(): int { return (int)($_SESSION['store_id'] ?? 0); }
function positive_number(mixed $value, string $label): float {
    if (!is_numeric($value) || (float)$value <= 0) {
        respond(['success' => false, 'message' => $label . ' must be greater than zero.'], 422);
    }
    return round((float)$value, 2);
}
function account_update(PDO $pdo, int $sid, string $paymentMethod, float $amount, string $direction): void {
    $paymentMethod = trim($paymentMethod) !== '' ? trim($paymentMethod) : 'Cash';
    $stmt = $pdo->prepare('SELECT id FROM cash_accounts WHERE store_id=? AND type=? LIMIT 1 FOR UPDATE');
    $stmt->execute([$sid, $paymentMethod]);
    $id = $stmt->fetchColumn();
    if (!$id) {
        $pdo->prepare('INSERT INTO cash_accounts (store_id,type,balance) VALUES (?,?,0)')->execute([$sid, $paymentMethod]);
        $id = (int)$pdo->lastInsertId();
    }
    $operator = $direction === 'income' ? '+' : '-';
    $pdo->prepare("UPDATE cash_accounts SET balance=balance {$operator} ? WHERE id=?")->execute([$amount, $id]);
}
