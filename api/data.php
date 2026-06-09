<?php
// ============================================================
// api/data.php — CRUD: rencana_pembelajaran, jurnal_mengajar, nilai_siswa
// Contoh: /api/data.php?tabel=jurnal_mengajar
// ============================================================
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']    ?? null;
$tabel  = $_GET['tabel'] ?? '';

// Whitelist tabel yang boleh diakses
$allowed = ['rencana_pembelajaran', 'jurnal_mengajar', 'nilai_siswa'];
if (!in_array($tabel, $allowed)) {
    jsonResponse(['error' => 'Tabel tidak valid'], 400);
}

$user = requireAuth();
$db   = getDB();

// ── GET: ambil data ──────────────────────────────────────────
if ($method === 'GET') {
    if ($user['role'] === 'supervisor') {
        // Supervisor: lihat semua data + nama guru (LEFT JOIN: tampil juga jika guru_id null)
        $sql = "SELECT d.*, u.nama_lengkap as nama_guru
                FROM `$tabel` d
                LEFT JOIN users u ON u.id = d.guru_id
                ORDER BY d.created_at DESC";
        $st = $db->query($sql);
    } else {
        // Guru: hanya data milik sendiri
        $sql = "SELECT * FROM `$tabel` WHERE guru_id = ? ORDER BY created_at DESC";
        $st  = $db->prepare($sql);
        $st->execute([$user['id']]);
    }
    $rows = $st->fetchAll();

    // Parse JSON field data_siswa untuk nilai_siswa
    if ($tabel === 'nilai_siswa') {
        foreach ($rows as &$row) {
            $row['data_siswa'] = json_decode($row['data_siswa'] ?? '[]', true);
        }
    }
    jsonResponse($rows);
}

// ── POST: tambah data (guru saja) ────────────────────────────
if ($method === 'POST') {
    $body    = getBody();
    $guru_id = $user['role'] === 'guru' ? $user['id'] : ($body['guru_id'] ?? $user['id']);

    if ($tabel === 'rencana_pembelajaran') {
        $st = $db->prepare("INSERT INTO rencana_pembelajaran (guru_id, judul, kelas, bulan, catatan) VALUES (?,?,?,?,?)");
        $st->execute([
            $guru_id,
            trim($body['judul']   ?? ''),
            trim($body['kelas']   ?? ''),
            trim($body['bulan']   ?? ''),
            trim($body['catatan'] ?? ''),
        ]);
    }

    if ($tabel === 'jurnal_mengajar') {
        if (empty($body['tanggal']) || empty($body['materi'])) {
            jsonResponse(['error' => 'Tanggal dan materi wajib diisi'], 400);
        }
        $st = $db->prepare("INSERT INTO jurnal_mengajar (guru_id, tanggal, kelas, materi, catatan) VALUES (?,?,?,?,?)");
        $st->execute([
            $guru_id,
            $body['tanggal'],
            trim($body['kelas']   ?? ''),
            trim($body['materi']),
            trim($body['catatan'] ?? ''),
        ]);
    }

    if ($tabel === 'nilai_siswa') {
        $dataSiswa = json_encode($body['data_siswa'] ?? []);
        // Guru: selalu gunakan ID sendiri; Supervisor: ambil dari body
        if ($user['role'] === 'guru') {
            $guruIdNilai = $user['id'];
        } else {
            $guruIdNilai = isset($body['guru_id']) && $body['guru_id'] !== null && $body['guru_id'] !== ''
                ? intval($body['guru_id'])
                : null;
        }
        $st = $db->prepare("INSERT INTO nilai_siswa (guru_id, kelas, mata_pelajaran, kkm, data_siswa) VALUES (?,?,?,?,?)");
        $st->execute([
            $guruIdNilai,
            trim($body['kelas']          ?? ''),
            trim($body['mata_pelajaran'] ?? ''),
            intval($body['kkm']          ?? 75),
            $dataSiswa,
        ]);
    }

    jsonResponse(['message' => 'Data berhasil disimpan', 'id' => $db->lastInsertId()], 201);
}

// ── PUT: update data ─────────────────────────────────────────
if ($method === 'PUT' && $id) {
    // Cek kepemilikan (guru hanya bisa edit milik sendiri)
    $st = $db->prepare("SELECT guru_id FROM `$tabel` WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();

    if (!$row) jsonResponse(['error' => 'Data tidak ditemukan'], 404);
    if ($user['role'] === 'guru' && $row['guru_id'] != $user['id']) {
        jsonResponse(['error' => 'Akses ditolak'], 403);
    }

    $body = getBody();

    if ($tabel === 'rencana_pembelajaran') {
        $db->prepare("UPDATE rencana_pembelajaran SET judul=?, kelas=?, bulan=?, catatan=? WHERE id=?")
           ->execute([trim($body['judul']??''), trim($body['kelas']??''), trim($body['bulan']??''), trim($body['catatan']??''), $id]);
    }
    if ($tabel === 'jurnal_mengajar') {
        $db->prepare("UPDATE jurnal_mengajar SET tanggal=?, kelas=?, materi=?, catatan=? WHERE id=?")
           ->execute([$body['tanggal']??'', trim($body['kelas']??''), trim($body['materi']??''), trim($body['catatan']??''), $id]);
    }
    if ($tabel === 'nilai_siswa') {
        $db->prepare("UPDATE nilai_siswa SET kelas=?, mata_pelajaran=?, kkm=?, data_siswa=? WHERE id=?")
           ->execute([trim($body['kelas']??''), trim($body['mata_pelajaran']??''), intval($body['kkm']??75), json_encode($body['data_siswa']??[]), $id]);
    }

    jsonResponse(['message' => 'Data berhasil diperbarui']);
}

// ── DELETE: hapus data ───────────────────────────────────────
if ($method === 'DELETE' && $id) {
    $st = $db->prepare("SELECT guru_id FROM `$tabel` WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();

    if (!$row) jsonResponse(['error' => 'Data tidak ditemukan'], 404);
    if ($user['role'] === 'guru' && $row['guru_id'] != $user['id']) {
        jsonResponse(['error' => 'Akses ditolak'], 403);
    }

    $db->prepare("DELETE FROM `$tabel` WHERE id = ?")->execute([$id]);
    jsonResponse(['message' => 'Data berhasil dihapus']);
}

jsonResponse(['error' => 'Method tidak didukung'], 405);
