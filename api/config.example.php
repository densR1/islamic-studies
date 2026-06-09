<?php
// ============================================================
// KONFIGURASI DATABASE
// Ganti sesuai data hosting cPanel Anda
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'nama_database');   // ← ganti: nama database di cPanel
define('DB_USER', 'nama_user');       // ← ganti: username database di cPanel
define('DB_PASS', 'password_db');     // ← ganti: password database di cPanel
define('DB_CHARSET', 'utf8mb4');

// Session config
define('SESSION_LIFETIME', 60 * 60 * 8); // 8 jam
define('SESSION_NAME', 'is_session');

// ── CORS ─────────────────────────────────────────────────────
// Kosongkan jika frontend & API berada di domain yang sama (paling aman).
// Isi hanya jika frontend di-host di domain berbeda, mis:
//   define('ALLOWED_ORIGINS', ['https://sekolah.sch.id']);
define('ALLOWED_ORIGINS', []);

// ── Helper: deteksi koneksi HTTPS (utk flag cookie 'secure') ─
function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

// ── Helper: kirim header CORS hanya utk origin yang diizinkan ─
function applyCors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    // Origin kosong = request same-origin → tidak perlu header CORS.
    if ($origin && in_array($origin, ALLOWED_ORIGINS, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
}

// ── Koneksi PDO ──────────────────────────────────────────────
function getDB()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Koneksi database gagal']));
        }
    }
    return $pdo;
}

// ── Helper: response JSON ────────────────────────────────────
function jsonResponse($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json');
    applyCors();
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Helper: ambil body JSON dari request ─────────────────────
function getBody(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

// ── Helper: cek & ambil session aktif ───────────────────────
function requireAuth(): array
{
    $token = $_COOKIE[SESSION_NAME] ?? '';
    if (!$token) {
        jsonResponse(['error' => 'Tidak terautentikasi'], 401);
    }

    $db  = getDB();
    $sql = "SELECT s.user_id, s.expires_at,u.id, u.nama_lengkap, u.email, u.role, u.status, u.kelas, u.nip
            FROM sessions s
            JOIN users u ON u.id = s.user_id
            WHERE s.id = ? AND s.expires_at > NOW()";
    $st  = $db->prepare($sql);
    $st->execute([$token]);
    $user = $st->fetch();

    if (!$user) {
        jsonResponse(['error' => 'Sesi tidak valid atau sudah berakhir'], 401);
    }
    if ($user['status'] === 'nonaktif') {
        jsonResponse(['error' => 'Akun Anda telah dinonaktifkan'], 403);
    }
    return $user;
}

// ── Helper: pastikan role supervisor ────────────────────────
function requireSupervisor(): array
{
    $user = requireAuth();
    if ($user['role'] !== 'supervisor') {
        jsonResponse(['error' => 'Akses ditolak — hanya supervisor'], 403);
    }
    return $user;
}

// Handle preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    applyCors();
    exit;
}
