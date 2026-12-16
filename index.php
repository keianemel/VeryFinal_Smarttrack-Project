<?php
require_once __DIR__ . '/config.php';

try {
    $task = action();
    $data = input();
    if ($task === 'register' && method() === 'POST') {
        $fullName = trim((string)($data['full_name'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $storeName = trim((string)($data['store_name'] ?? ''));
        $location = trim((string)($data['location'] ?? ''));
        if ($fullName === '' || $username === '' || $storeName === '' || strlen($password) < 8) {
            respond(['success'=>false,'message'=>'Complete all required fields. Password must be at least 8 characters.'], 422);
        }
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO stores (name,location,currency,receipt_header) VALUES (?,?,?,?)')
            ->execute([$storeName, $location, 'PHP', $storeName . "\n" . $location]);
        $sid = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO users (store_id,full_name,username,password_hash) VALUES (?,?,?,?)');
        $stmt->execute([$sid,$fullName,$username,password_hash($password,PASSWORD_DEFAULT)]);
        $uid = (int)$pdo->lastInsertId();
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $uid;
        $_SESSION['store_id'] = $sid;
        respond(['success'=>true,'message'=>'Account created.','redirect'=>'dashboard.html'], 201);
    }
    if ($task === 'login' && method() === 'POST') {
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $pdo = db();
        $stmt = $pdo->prepare('SELECT u.id,u.store_id,u.full_name,u.password_hash FROM users u WHERE u.username=? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(['success'=>false,'message'=>'Incorrect username or password.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['store_id'] = (int)$user['store_id'];
        respond(['success'=>true,'redirect'=>'dashboard.html']);
    }
    if ($task === 'me' && method() === 'GET') {
        require_login();
        $stmt = db()->prepare('SELECT u.full_name,s.name AS store_name FROM users u JOIN stores s ON s.id=u.store_id WHERE u.id=? AND s.id=?');
        $stmt->execute([(int)$_SESSION['user_id'],store_id()]);
        $user = $stmt->fetch();
        if (!$user) respond(['success'=>false,'message'=>'Account not found.'],404);
        respond(['success'=>true,'user'=>$user]);
    }
    if ($task === 'logout' && method() === 'POST') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
        respond(['success'=>true,'message'=>'Signed out.']);
    }
    respond(['success'=>false,'message'=>'Unknown action.'],400);
} catch (PDOException $e) {
    if ((string)$e->getCode() === '23000') respond(['success'=>false,'message'=>'That username is already registered.'],409);
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Authentication request failed.'],500);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Authentication request failed.'],500);
}
