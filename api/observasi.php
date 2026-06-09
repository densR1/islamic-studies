<?php
// ============================================================
// api/observasi.php — Observasi & Aspek Penilaian
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'observasi'; // observasi | aspek
$id     = $_GET['id'] ?? null;

$user = requireAuth();
$db   = getDB();

// ════════════════════════════════════════════════════════════
// ASPEK OBSERVASI
// ════════════════════════════════════════════════════════════

if ($action === 'aspek') {
    if ($method === 'GET') {
        $st = $db->query("SELECT * FROM aspek_observasi WHERE aktif = 1 ORDER BY urutan");
        jsonResponse($st->fetchAll());
    }
    if ($method === 'POST') {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $body = getBody();
        // Bisa terima array (simpan semua sekaligus) atau satu aspek
        if (isset($body[0])) {
            // Array: replace semua aspek
            $db->beginTransaction();
            $db->query("UPDATE aspek_observasi SET aktif = 0"); // soft-delete lama
            foreach ($body as $i => $aspek) {
                $db->prepare("INSERT INTO aspek_observasi (label, deskripsi, urutan) VALUES (?,?,?)")
                    ->execute([trim($aspek['label']), trim($aspek['deskripsi'] ?? ''), $i + 1]);
            }
            $db->commit();
            jsonResponse(['message' => 'Aspek berhasil disimpan']);
        }
        // Satu aspek baru
        $db->prepare("INSERT INTO aspek_observasi (label, deskripsi, urutan) VALUES (?,?,?)")
            ->execute([trim($body['label'] ?? ''), trim($body['deskripsi'] ?? ''), intval($body['urutan'] ?? 0)]);
        jsonResponse(['message' => 'Aspek ditambahkan', 'id' => $db->lastInsertId()], 201);
    }

    if ($method === 'PUT' && $id) {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $body = getBody();
        $db->prepare("UPDATE aspek_observasi SET label=?, deskripsi=?, urutan=?, aktif=? WHERE id=?")
            ->execute([trim($body['label'] ?? ''), trim($body['deskripsi'] ?? ''), intval($body['urutan'] ?? 0), intval($body['aktif'] ?? 1), $id]);
        jsonResponse(['message' => 'Aspek diperbarui']);
    }

    if ($method === 'DELETE' && $id) {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $db->prepare("UPDATE aspek_observasi SET aktif = 0 WHERE id = ?")->execute([$id]);
        jsonResponse(['message' => 'Aspek dihapus']);
    }
}

// ════════════════════════════════════════════════════════════
// OBSERVASI
// ════════════════════════════════════════════════════════════

if ($action === 'observasi') {

    // GET: ambil observasi
    if ($method === 'GET') {
        if ($user['role'] === 'supervisor') {
            // LEFT JOIN: tampil meski guru atau supervisor sudah dihapus
            $st = $db->query("
                SELECT o.*, g.nama_lengkap as nama_guru, s.nama_lengkap as nama_supervisor
                FROM observasi o
                LEFT JOIN users g ON g.id = o.guru_id
                LEFT JOIN users s ON s.id = o.supervisor_id
                ORDER BY o.tanggal DESC
            ");
        } else {
            // Guru: hanya observasi tentang dirinya
            $st = $db->prepare("
                SELECT o.*, s.nama_lengkap as nama_supervisor
                FROM observasi o
                LEFT JOIN users s ON s.id = o.supervisor_id
                WHERE o.guru_id = ?
                ORDER BY o.tanggal DESC
            ");
            $st->execute([$user['id']]);
        }
        $rows = $st->fetchAll();
        foreach ($rows as &$row) {
            $row['skor_per_aspek'] = json_decode($row['skor_per_aspek'] ?? '[]', true);
        }
        jsonResponse($rows);
    }

    // POST: simpan hasil observasi (supervisor saja)
    if ($method === 'POST') {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $body = getBody();

        $guru_id      = intval($body['guru_id']  ?? 0);
        $tanggal      = $body['tanggal']          ?? date('Y-m-d');
        $kelas        = trim($body['kelas']       ?? '');
        $materi       = trim($body['materi']      ?? '');
        $skorPerAspek = $body['skor_per_aspek']   ?? [];
        $catatan      = trim($body['catatan']     ?? '');

        if (!$guru_id) jsonResponse(['error' => 'guru_id wajib diisi'], 400);

        // Hitung total skor
        $totalSkor = array_sum(array_column($skorPerAspek, 'skor'));

        $st = $db->prepare("
            INSERT INTO observasi (guru_id, supervisor_id, tanggal, kelas, materi, skor_per_aspek, total_skor, catatan)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $st->execute([
            $guru_id,
            $user['id'],
            $tanggal,
            $kelas,
            $materi,
            json_encode($skorPerAspek),
            $totalSkor,
            $catatan
        ]);
        jsonResponse(['message' => 'Observasi berhasil disimpan', 'id' => $db->lastInsertId()], 201);
    }

    // PUT: update observasi (supervisor saja)
    if ($method === 'PUT' && $id) {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $body         = getBody();
        $skorPerAspek = $body['skor_per_aspek'] ?? [];
        $totalSkor    = array_sum(array_column($skorPerAspek, 'skor'));

        $db->prepare("
            UPDATE observasi SET tanggal=?, kelas=?, materi=?, skor_per_aspek=?, total_skor=?, catatan=?
            WHERE id=?
        ")->execute([
            $body['tanggal'] ?? date('Y-m-d'),
            trim($body['kelas']   ?? ''),
            trim($body['materi']  ?? ''),
            json_encode($skorPerAspek),
            $totalSkor,
            trim($body['catatan'] ?? ''),
            $id
        ]);
        jsonResponse(['message' => 'Observasi diperbarui']);
    }

    // DELETE: hapus observasi (supervisor saja)
    if ($method === 'DELETE' && $id) {
        if ($user['role'] !== 'supervisor') jsonResponse(['error' => 'Akses ditolak'], 403);
        $db->prepare("DELETE FROM observasi WHERE id = ?")->execute([$id]);
        jsonResponse(['message' => 'Observasi dihapus']);
    }
}

jsonResponse(['error' => 'Endpoint tidak ditemukan'], 404);
