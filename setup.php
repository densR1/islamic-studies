<?php
// ============================================================
// setup.php — Buat akun supervisor pertama
// !! HAPUS FILE INI SETELAH DIJALANKAN !!
//
// Cara pakai:
// 1. Buka browser → localhost/islamic-studies/setup.php
// 2. Isi form → klik Buat Akun
// 3. Setelah berhasil → HAPUS file ini dari server
// ============================================================
require_once __DIR__ . '/api/config.php';

// Kunci keamanan setup — WAJIB ganti sebelum dipakai.
const SETUP_KEY = 'SIGURU2025';

$pesan  = '';
$sukses = false;

// ── Kunci-diri: kalau supervisor sudah ada, setup ini nonaktif total ──
// Jadi meskipun file ini lupa dihapus, tidak bisa dipakai untuk
// me-reset / mengambil alih akun supervisor.
$sudahTerpasang = false;
$dbError        = false;
try {
    $db = getDB();
    $sudahTerpasang = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'supervisor'")->fetchColumn() > 0;
} catch (PDOException $e) {
    // Tabel belum dibuat → schema SQL belum dijalankan.
    $dbError = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$sudahTerpasang && !$dbError) {
    $nama     = trim($_POST['nama']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm']  ?? '';
    $kunci    = trim($_POST['kunci']    ?? '');

    if (!hash_equals(SETUP_KEY, $kunci)) {
        $pesan = '❌ Kunci keamanan salah.';
    } elseif (!$nama || !$email || !$password) {
        $pesan = '❌ Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = '❌ Format email tidak valid.';
    } elseif ($password !== $konfirm) {
        $pesan = '❌ Password dan konfirmasi tidak sama.';
    } elseif (strlen($password) < 8) {
        $pesan = '❌ Password minimal 8 karakter.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("INSERT INTO users (nama_lengkap, email, password, role, status) VALUES (?,?,?,'supervisor','aktif')")
               ->execute([$nama, $email, $hash]);

            $sukses         = true;
            $sudahTerpasang = true;
            $pesan          = "✅ Akun supervisor berhasil dibuat!";
        } catch (PDOException $e) {
            // Jangan bocorkan detail DB ke browser.
            $pesan = '❌ Gagal membuat akun. Periksa kembali data atau koneksi database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup SiGuru Islam</title>
<style>
  body { font-family:'Segoe UI',sans-serif; background:#f0f4f2; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; }
  .card { background:#fff; border-radius:16px; padding:32px; width:100%; max-width:440px; box-shadow:0 8px 32px rgba(0,0,0,0.12); }
  h1 { font-size:20px; color:#1a4731; margin-bottom:6px; }
  p.sub { font-size:13px; color:#6b7280; margin-bottom:24px; }
  label { display:block; font-size:12px; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:5px; }
  input { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:9px; font-size:14px; font-family:inherit; margin-bottom:14px; outline:none; box-sizing:border-box; }
  input:focus { border-color:#3db872; box-shadow:0 0 0 3px rgba(61,184,114,0.1); }
  .btn { width:100%; padding:13px; background:linear-gradient(135deg,#2d7a4f,#1a4731); color:#fff; border:none; border-radius:9px; font-size:14px; font-weight:700; cursor:pointer; margin-top:4px; }
  .pesan { padding:12px 14px; border-radius:9px; font-size:13px; margin-bottom:18px; }
  .pesan.ok  { background:#e8f5ee; color:#1a4731; border:1px solid #a7f3d0; }
  .pesan.err { background:#fef2f2; color:#dc2626; border:1px solid #fca5a5; }
  .warn { background:#fdf6e3; border:1px solid #fcd34d; border-radius:9px; padding:12px 14px; font-size:12px; color:#92400e; margin-bottom:20px; }
  .hapus-info { background:#dbeafe; border-radius:9px; padding:14px; font-size:13px; color:#1e40af; margin-top:16px; line-height:1.6; }
</style>
</head>
<body>
<div class="card">
  <h1>🕌 Setup SiGuru Islam</h1>
  <p class="sub">Buat akun Supervisor pertama. Jalankan hanya sekali lalu hapus file ini.</p>

  <?php if ($dbError): ?>
    <div class="pesan err">❌ Database belum siap. Jalankan dulu <code>islamic-studies-schema.sql</code> di phpMyAdmin, lalu muat ulang halaman ini.</div>

  <?php elseif ($sudahTerpasang): ?>
    <?php if ($sukses): ?>
      <div class="pesan ok"><?= $pesan ?></div>
    <?php endif; ?>
    <div class="hapus-info">
      <strong>⚠️ Akun supervisor sudah ada — setup ini terkunci.</strong><br><br>
      <strong>Hapus file <code>setup.php</code> ini dari server sekarang.</strong><br>
      Lalu buka <a href="islamic-studies-login.html">halaman login</a> dan masuk dengan akun supervisor.<br><br>
      Lupa password supervisor? Reset manual lewat phpMyAdmin (lihat catatan di bawah).
    </div>

  <?php else: ?>
    <div class="warn">⚠️ <strong>Kunci Keamanan</strong> wajib diisi. Kunci diatur di dalam file <code>setup.php</code> (konstanta <code>SETUP_KEY</code>) — ganti dulu sebelum dipakai.</div>

    <?php if ($pesan): ?>
      <div class="pesan err"><?= $pesan ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Kunci Keamanan *</label>
      <input type="password" name="kunci" placeholder="Masukkan kunci setup…" required>

      <label>Nama Lengkap Supervisor *</label>
      <input type="text" name="nama" placeholder="Cth: Budi Santoso, S.Pd.I" required>

      <label>Email *</label>
      <input type="email" name="email" placeholder="supervisor@sekolah.sch.id" required>

      <label>Password * (min. 8 karakter)</label>
      <input type="password" name="password" placeholder="Buat password kuat…" required>

      <label>Konfirmasi Password *</label>
      <input type="password" name="konfirm" placeholder="Ulangi password…" required>

      <button class="btn" type="submit">🚀 Buat Akun Supervisor</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
