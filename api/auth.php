<?php
// ============================================================
// api/auth.php — Login, logout, cek session
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── POST /api/auth.php?action=login ─────────────────────────
if ($method === 'POST' && $action === 'login') {
    $body     = getBody();
    $email    = trim($body['email']    ?? '');
    $password = trim($body['password'] ?? '');

    if (!$email || !$password) {
        jsonResponse(['error' => 'Email dan password wajib diisi'], 400);
    }

    $db = getDB();
    $st = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

    // Cek user dan password
    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['error' => 'Email atau password salah'], 401);
    }

    // Cek status aktif
    if ($user['status'] === 'nonaktif') {
        jsonResponse(['error' => 'Akun Anda telah dinonaktifkan. Hubungi supervisor.'], 403);
    }

    // Buat session token
    $token     = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

    $db->prepare("INSERT INTO sessions (id, user_id, expires_at) VALUES (?, ?, ?)")
        ->execute([$token, $user['id'], $expiresAt]);

    // Hapus session lama yang sudah expired
    $db->prepare("DELETE FROM sessions WHERE expires_at < NOW()")->execute();

    // Set cookie httpOnly (secure otomatis aktif saat diakses via HTTPS)
    setcookie(SESSION_NAME, $token, [
        'expires'  => time() + SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => isHttps(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    jsonResponse([
        'user'  => [
            'id'          => $user['id'],
            'nama_lengkap' => $user['nama_lengkap'],
            'email'       => $user['email'],
            'role'        => $user['role'],
            'kelas'       => $user['kelas'],
            'nip'         => $user['nip'],
        ]
    ]);
}

// ── GET /api/auth.php?action=me ──────────────────────────────
if ($method === 'GET' && $action === 'me') {
    $user = requireAuth();
    jsonResponse([
        'id'          => $user['id'],
        'nama_lengkap' => $user['nama_lengkap'],
        'email'       => $user['email'],
        'role'        => $user['role'],
        'kelas'       => $user['kelas'],
        'nip'         => $user['nip'],
        'status'      => $user['status'],
    ]);
}

// ── POST /api/auth.php?action=logout ────────────────────────
if ($method === 'POST' && $action === 'logout') {
    $token = $_COOKIE[SESSION_NAME] ?? '';
    if ($token) {
        $db = getDB();
        $db->prepare("DELETE FROM sessions WHERE id = ?")->execute([$token]);
    }
    setcookie(SESSION_NAME, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => isHttps(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    jsonResponse(['message' => 'Berhasil logout']);
}
jsonResponse(['error' => 'Endpoint tidak ditemukan'], 404);
