-- ============================================================
-- SIGURU ISLAM — MySQL Schema
-- Jalankan di: cPanel → phpMyAdmin → pilih database → SQL
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ── TABEL: users ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(150) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,    -- bcrypt hash
  nip         VARCHAR(50),
  role        ENUM('guru','supervisor') NOT NULL DEFAULT 'guru',
  status      ENUM('aktif','nonaktif')  NOT NULL DEFAULT 'aktif',
  kelas       VARCHAR(50),
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TABEL: sessions ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sessions (
  id          VARCHAR(128) PRIMARY KEY,
  user_id     INT NOT NULL,
  expires_at  DATETIME NOT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user    (user_id),
  INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TABEL: rencana_pembelajaran ─────────────────────────────
CREATE TABLE IF NOT EXISTS rencana_pembelajaran (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  guru_id     INT NOT NULL,
  judul       VARCHAR(255) NOT NULL,
  kelas       VARCHAR(50),
  bulan       VARCHAR(50),
  file_url    VARCHAR(500),
  catatan     LONGTEXT,                          -- LONGTEXT: menampung HTML LP dari AI
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_guru (guru_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TABEL: jurnal_mengajar ───────────────────────────────────
CREATE TABLE IF NOT EXISTS jurnal_mengajar (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  guru_id     INT NOT NULL,
  tanggal     DATE NOT NULL,
  kelas       VARCHAR(50),
  materi      VARCHAR(255) NOT NULL,
  catatan     TEXT,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_guru (guru_id),
  INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TABEL: nilai_siswa ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS nilai_siswa (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  guru_id         INT,                           -- nullable: instrumen bisa tanpa guru spesifik
  kelas           VARCHAR(50),
  mata_pelajaran  VARCHAR(100),
  kkm             INT DEFAULT 75,
  data_siswa      JSON,
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_guru (guru_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TABEL: aspek_observasi ──────────────────────────────────
CREATE TABLE IF NOT EXISTS aspek_observasi (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  label       VARCHAR(255) NOT NULL,
  deskripsi   TEXT,
  urutan      INT DEFAULT 0,
  aktif       TINYINT(1) DEFAULT 1,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data aspek default
INSERT INTO aspek_observasi (label, deskripsi, urutan) VALUES
('Kelengkapan Rencana Pembelajaran', 'Tersedianya dokumen RP, lengkap dan sesuai CP/ATP/TP', 1),
('Pembukaan & Apersepsi', 'Doa, motivasi, dan keterhubungan materi dengan kehidupan Islami', 2),
('Penguasaan Materi PAI', 'Kedalaman materi, ayat/hadits relevan, kontekstual', 3),
('Strategi & Metode Pembelajaran', 'Variasi metode, student-centered, sesuai karakteristik SD', 4),
('Penggunaan Media & Sumber Belajar', 'Media visual, Al-Quran, buku PAI, lingkungan sekitar', 5),
('Pengelolaan Kelas & Waktu', 'Kondisi kelas kondusif, alokasi waktu efektif', 6),
('Penilaian Proses (Formatif)', 'Observasi, tanya-jawab, cek pemahaman selama KBM', 7),
('Penutupan & Refleksi', 'Kesimpulan, doa penutup, penguatan nilai Islami', 8),
('Profesionalisme & Sikap Guru', 'Penampilan, bahasa, interaksi positif dengan siswa', 9),
('Integrasi Nilai Islam', 'Keteladanan, kisah Nabi/Sahabat, nilai karakter Islami dalam KBM', 10);

-- ── TABEL: observasi ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS observasi (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  guru_id         INT NOT NULL,
  supervisor_id   INT NOT NULL,
  tanggal         DATE NOT NULL,
  kelas           VARCHAR(50),
  materi          VARCHAR(255),
  skor_per_aspek  JSON,
  total_skor      INT,
  catatan         TEXT,
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (guru_id)       REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (supervisor_id) REFERENCES users(id),
  INDEX idx_guru (guru_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SELESAI
-- Langkah selanjutnya:
-- 1. Jalankan SQL ini di phpMyAdmin
-- 2. Buka localhost/islamic-studies/setup.php di browser
-- 3. Isi form untuk membuat akun supervisor pertama
-- 4. HAPUS setup.php setelah akun berhasil dibuat
-- ============================================================
