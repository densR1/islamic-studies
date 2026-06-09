<?php
// ============================================================
// api/users.php — CRUD guru (hanya supervisor)
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

// ── GET: daftar semua guru / satu guru ───────────────────────
if ($method === 'GET') {
    $spv = requireSupervisor();
    $db  = getDB();

    if ($id) {
        $st = $db->prepare("SELECT id, nama_lengkap, email, nip, role, status, kelas, created_at FROM users WHERE id = ?");
        $st->execute([$id]);
        $user = $st->fetch();
        if (!$user) jsonResponse(['error' => 'User tidak ditemukan'], 404);
        jsonResponse($user);
    }

    $role = $_GET['role'] ?? null;
    if ($role) {
        $st = $db->prepare("SELECT id, nama_lengkap, email, nip, role, status, kelas, created_at FROM users WHERE role = ? ORDER BY nama_lengkap");
        $st->execute([$role]);
    } else {
        $st = $db->query("SELECT id, nama_lengkap, email, nip, role, status, kelas, created_at FROM users ORDER BY role, nama_lengkap");
    }
    jsonResponse($st->fetchAll());
}

// ── POST: buat akun guru baru ────────────────────────────────
if ($method === 'POST') {
    $spv  = requireSupervisor();
    $body = getBody();

    $nama     = trim($body['nama_lengkap'] ?? '');
    $email    = trim($body['email']        ?? '');
    $password = trim($body['password']     ?? '');
    $nip      = trim($body['nip']          ?? '');
    $role     = $body['role']   ?? 'guru';
    $status   = $body['status'] ?? 'aktif';
    $kelas    = trim($body['kelas'] ?? '');

    if (!$nama || !$email || !$password) {
        jsonResponse(['error' => 'Nama, email, dan password wajib diisi'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Format email tidak valid'], 400);
    }
    if (strlen($password) < 8) {
        jsonResponse(['error' => 'Password minimal 8 karakter'], 400);
    }

    $db   = getDB();
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    try {
        $st = $db->prepare("INSERT INTO users (nama_lengkap, email, password, nip, role, status, kelas) VALUES (?,?,?,?,?,?,?)");
        $st->execute([$nama, $email, $hash, $nip, $role, $status, $kelas]);
        jsonResponse(['message' => 'Akun berhasil dibuat', 'id' => $db->lastInsertId()], 201);
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'Duplicate entry')) {
            jsonResponse(['error' => 'Email sudah terdaftar'], 409);
        }
        jsonResponse(['error' => 'Gagal membuat akun'], 500);
    }
}

// ── PUT: update data guru ────────────────────────────────────
if ($method === 'PUT' && $id) {
    $spv  = requireSupervisor();
    $body = getBody();
    $db   = getDB();

    $fields = [];
    $params = [];

    if (isset($body['nama_lengkap'])) { $fields[] = 'nama_lengkap = ?'; $params[] = trim($body['nama_lengkap']); }
    if (isset($body['nip']))          { $fields[] = 'nip = ?';          $params[] = trim($body['nip']); }
    if (isset($body['role']))         { $fields[] = 'role = ?';         $params[] = $body['role']; }
    if (isset($body['status']))       { $fields[] = 'status = ?';       $params[] = $body['status']; }
    if (isset($body['kelas']))        { $fields[] = 'kelas = ?';        $params[] = trim($body['kelas']); }
    if (!empty($body['password'])) {
        $fields[] = 'password = ?';
        $params[] = password_hash($body['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    }

    if (empty($fields)) jsonResponse(['error' => 'Tidak ada data yang diubah'], 400);

    $params[] = $id;
    $db->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    jsonResponse(['message' => 'Data berhasil diperbarui']);
}

// ── DELETE: hapus / nonaktifkan guru ─────────────────────────
if ($method === 'DELETE' && $id) {
    $spv = requireSupervisor();
    $db  = getDB();

    // Soft delete: set nonaktif (data historis tetap tersimpan)
    $db->prepare("UPDATE users SET status = 'nonaktif' WHERE id = ? AND role = 'guru'")->execute([$id]);
    // Hapus semua sesi aktif guru tersebut
    $db->prepare("DELETE FROM sessions WHERE user_id = ?")->execute([$id]);
    jsonResponse(['message' => 'Akun guru telah dinonaktifkan']);
}

jsonResponse(['error' => 'Method tidak didukung'], 405);
