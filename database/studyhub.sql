-- SKRIP FINAL DATABASE STUDYHUB (SELURUH PROGRES)
-- PROGRES 1: DATABASE & TABEL AWAL

-- Membuat database studyhub jika belum ada lalu memilihnya
CREATE DATABASE IF NOT EXISTS studyhub;
USE studyhub;

-- Tabel master program studi
CREATE TABLE program_studi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_prodi VARCHAR(100) NOT NULL
);

-- Master data awal program studi
INSERT INTO program_studi (nama_prodi) VALUES
('D3 Manajemen Informatika'),
('S1 Ilmu Komputer'),
('S1 Sistem Informasi');

-- Tabel pengguna awal (sebelum dipisah antara admin dan mahasiswa)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(30) UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mahasiswa') NOT NULL,
    prodi_id INT NULL,
    semester INT NULL,
    FOREIGN KEY (prodi_id) REFERENCES program_studi(id)
);

-- Tabel mata kuliah per program studi dan semester
CREATE TABLE mata_kuliah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_mk VARCHAR(150) NOT NULL,
    prodi_id INT NOT NULL,
    semester INT NOT NULL,
    FOREIGN KEY (prodi_id) REFERENCES program_studi(id)
);

-- Tabel materi kuliah (otomatis terhapus jika mata kuliah dihapus)
CREATE TABLE materi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    mata_kuliah_id INT NOT NULL,
    tahun_arsip YEAR NOT NULL,
    kategori ENUM('Teori', 'Praktikum') NOT NULL,
    jenis_berkas ENUM('PDF', 'PPT') NOT NULL,
    link_drive TEXT NOT NULL,
    deskripsi TEXT,
    FOREIGN KEY (mata_kuliah_id)
        REFERENCES mata_kuliah(id)
        ON DELETE CASCADE
);

-- PROGRES 2: NORMALISASI, PEMBERSIHAN & PEMISAHAN USER

-- Menambah batas jumlah semester per prodi untuk validasi trigger
ALTER TABLE program_studi
    ADD COLUMN jumlah_semester INT NOT NULL DEFAULT 6;
UPDATE program_studi SET jumlah_semester = 6 WHERE id = 1;
UPDATE program_studi SET jumlah_semester = 8 WHERE id IN (2, 3);

-- 1. Cek mata kuliah ganda berdasarkan nama_mk, prodi_id, dan semester
SELECT nama_mk, prodi_id, semester, COUNT(*) AS jumlah
FROM mata_kuliah
GROUP BY nama_mk, prodi_id, semester
HAVING COUNT(*) > 1;

-- Mengalihkan referensi materi dari mata kuliah ganda ke id terkecil (asli)
UPDATE materi
JOIN mata_kuliah dup ON materi.mata_kuliah_id = dup.id
JOIN mata_kuliah asli
    ON asli.nama_mk = dup.nama_mk
    AND asli.prodi_id = dup.prodi_id
    AND asli.semester = dup.semester
    AND asli.id < dup.id
SET materi.mata_kuliah_id = asli.id;

-- Menghapus data mata kuliah ganda setelah referensi materi dipindahkan
DELETE dup FROM mata_kuliah dup
JOIN mata_kuliah asli
    ON asli.nama_mk = dup.nama_mk
    AND asli.prodi_id = dup.prodi_id
    AND asli.semester = dup.semester
    AND asli.id < dup.id;

-- 2. Membuat tabel kategori terpisah dan mengisi data master kategori
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    keterangan VARCHAR(150) NULL
) ENGINE=InnoDB;

INSERT INTO kategori (nama_kategori, keterangan) VALUES
('Teori', 'Materi kuliah teori'),
('Praktikum', 'Modul dan materi praktikum');

SELECT * FROM kategori;

-- 3. Menambah kolom kategori_id & jumlah_dilihat pada materi lalu migrasi nilai kategori
ALTER TABLE materi
    ADD COLUMN kategori_id INT NULL AFTER tahun_arsip,
    ADD COLUMN jumlah_dilihat INT NOT NULL DEFAULT 0;

UPDATE materi
JOIN kategori ON materi.kategori = kategori.nama_kategori
SET materi.kategori_id = kategori.id;

SELECT COUNT(*) AS belum_terisi FROM materi WHERE kategori_id IS NULL;

-- 4. Mengunci relasi kategori_id dan menghapus kolom ENUM kategori lama
ALTER TABLE materi
    MODIFY kategori_id INT NOT NULL,
    ADD CONSTRAINT fk_materi_kategori
        FOREIGN KEY (kategori_id) REFERENCES kategori(id),
    DROP COLUMN kategori;

SELECT * FROM materi;

-- 5. Menambah unique key untuk mencegah mata kuliah ganda di prodi & semester yang sama
ALTER TABLE mata_kuliah
    ADD UNIQUE KEY uq_mk_prodi_semester (nama_mk, prodi_id, semester);

-- 6. Membuat tabel mahasiswa terpisah dan memindahkan data mahasiswa dari users
CREATE TABLE mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    npm VARCHAR(20) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    prodi_id INT NOT NULL,
    semester INT NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mahasiswa_prodi
        FOREIGN KEY (prodi_id) REFERENCES program_studi(id),
    INDEX idx_mhs_prodi_semester (prodi_id, semester)
) ENGINE=InnoDB;
INSERT INTO mahasiswa (nama, npm, username, password, prodi_id, semester)
SELECT nama, nim, username, password, prodi_id, semester
FROM users
WHERE role = 'mahasiswa'
  AND nim IS NOT NULL
  AND prodi_id IS NOT NULL
  AND semester IS NOT NULL;

SELECT
  (SELECT COUNT(*) FROM mahasiswa) AS mahasiswa_baru,
  (SELECT COUNT(*) FROM users WHERE role = 'mahasiswa') AS mahasiswa_lama;

-- 7. Khususkan tabel users untuk admin dan hapus tabel lama/arsip migrasi
CREATE TABLE users_baru (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users_baru (id, nama, username, password)
SELECT id, nama, username, password
FROM users
WHERE role = 'admin';

DROP TABLE IF EXISTS users;
RENAME TABLE users_baru TO users;
DROP TABLE IF EXISTS users_lama;

SELECT * FROM users;

-- PROGRES 3: TABEL LOG, RIWAYAT, FITUR INTERAKSI & VIEW

-- 8. Tabel log_aktivitas & riwayat_akses
CREATE TABLE log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    pelaku_id INT NULL,
    tabel VARCHAR(50) NOT NULL,
    aksi ENUM('TAMBAH', 'UBAH', 'HAPUS') NOT NULL,
    data_id INT NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    INDEX idx_log_waktu (waktu),
    INDEX idx_log_tabel_aksi (tabel, aksi)
) ENGINE=InnoDB;

CREATE TABLE riwayat_akses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    materi_id INT NOT NULL,
    waktu_akses DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_akses_mahasiswa
        FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_akses_materi
        FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
    INDEX idx_akses_materi (materi_id),
    INDEX idx_akses_mhs_waktu (mahasiswa_id, waktu_akses)
) ENGINE=InnoDB;

-- Tabel materi_favorit untuk bookmark materi mahasiswa
CREATE TABLE materi_favorit (
    mahasiswa_id INT NOT NULL,
    materi_id INT NOT NULL,
    ditambahkan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (mahasiswa_id, materi_id),
    CONSTRAINT fk_favorit_mahasiswa
        FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_favorit_materi
        FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
    INDEX idx_favorit_materi (materi_id)
) ENGINE=InnoDB;

-- Tabel forum_postingan untuk diskusi, request materi, dan review
CREATE TABLE forum_postingan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    mata_kuliah_id INT NULL,
    kategori ENUM('tanya_jawab', 'request_materi', 'review_materi') NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    status ENUM('terbuka', 'selesai') NOT NULL DEFAULT 'terbuka',
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_forum_mahasiswa
        FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_forum_mk
        FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE SET NULL,
    INDEX idx_forum_mahasiswa (mahasiswa_id),
    INDEX idx_forum_mk (mata_kuliah_id),
    INDEX idx_forum_kategori_status (kategori, status),
    INDEX idx_forum_dibuat (dibuat_pada)
) ENGINE=InnoDB;

-- Tabel forum_balasan untuk balasan diskusi pada postingan forum
CREATE TABLE forum_balasan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    postingan_id INT NOT NULL,
    mahasiswa_id INT NOT NULL,
    isi TEXT NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_balasan_postingan
        FOREIGN KEY (postingan_id) REFERENCES forum_postingan(id) ON DELETE CASCADE,
    CONSTRAINT fk_balasan_mahasiswa
        FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    INDEX idx_balasan_postingan (postingan_id, dibuat_pada),
    INDEX idx_balasan_mahasiswa (mahasiswa_id)
) ENGINE=InnoDB;

-- Tabel ulasan_materi untuk rating & komentar (unik per mahasiswa dan materi)
CREATE TABLE ulasan_materi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mahasiswa_id INT NOT NULL,
    rating TINYINT NOT NULL,
    komentar TEXT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ulasan (materi_id, mahasiswa_id),
    CONSTRAINT fk_ulasan_materi
        FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_mahasiswa
        FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    INDEX idx_ulasan_mahasiswa (mahasiswa_id)
) ENGINE=InnoDB;

-- Tabel koleksi_pribadi untuk menyimpan berkas koleksi pribadi mahasiswa
CREATE TABLE koleksi_pribadi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    nama_file_asli VARCHAR(255) NOT NULL,
    nama_file_simpan VARCHAR(255) NOT NULL UNIQUE,
    jenis_berkas VARCHAR(20) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    ukuran_file BIGINT UNSIGNED NOT NULL,
    diunggah_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_koleksi_mahasiswa (mahasiswa_id),

    CONSTRAINT fk_koleksi_mahasiswa
        FOREIGN KEY (mahasiswa_id)
        REFERENCES mahasiswa(id)
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

-- 9. Tambah indeks pencarian materi & view gabungan materi lengkap
ALTER TABLE materi
    ADD INDEX idx_materi_tahun (tahun_arsip),
    ADD INDEX idx_materi_mk_tahun (mata_kuliah_id, tahun_arsip);

CREATE OR REPLACE VIEW v_materi_lengkap AS
SELECT
    materi.id AS id,
    materi.judul AS judul,
    materi.tahun_arsip AS tahun_arsip,
    kategori.nama_kategori AS nama_kategori,
    materi.jenis_berkas AS jenis_berkas,
    materi.jumlah_dilihat AS jumlah_dilihat,
    mata_kuliah.nama_mk AS nama_mk,
    mata_kuliah.semester AS semester,
    program_studi.nama_prodi AS nama_prodi
FROM materi
JOIN kategori ON materi.kategori_id = kategori.id
JOIN mata_kuliah ON materi.mata_kuliah_id = mata_kuliah.id
JOIN program_studi ON mata_kuliah.prodi_id = program_studi.id;

-- PROGRES 4: TRIGGER OTOMATISASI & PENGECEKAN AKHIR

-- 10. Ubah delimiter sementara untuk membuat blok trigger
DELIMITER $$

-- Otomatis menambah jumlah_dilihat di materi saat ada riwayat_akses baru
DROP TRIGGER IF EXISTS trg_akses_hitung$$
CREATE TRIGGER trg_akses_hitung
AFTER INSERT ON riwayat_akses
FOR EACH ROW
BEGIN
    UPDATE materi
    SET jumlah_dilihat = jumlah_dilihat + 1
    WHERE id = NEW.materi_id;
END$$

-- Validasi batas semester mata kuliah & mahasiswa sesuai jumlah_semester prodi
DROP TRIGGER IF EXISTS trg_mk_semester_ins$$
CREATE TRIGGER trg_mk_semester_ins
BEFORE INSERT ON mata_kuliah
FOR EACH ROW
BEGIN
    DECLARE maks INT;
    SELECT jumlah_semester INTO maks FROM program_studi WHERE id = NEW.prodi_id;
    IF NEW.semester < 1 OR NEW.semester > maks THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Semester melebihi jumlah semester program studi';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_mk_semester_upd$$
CREATE TRIGGER trg_mk_semester_upd
BEFORE UPDATE ON mata_kuliah
FOR EACH ROW
BEGIN
    DECLARE maks INT;
    SELECT jumlah_semester INTO maks FROM program_studi WHERE id = NEW.prodi_id;
    IF NEW.semester < 1 OR NEW.semester > maks THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Semester melebihi jumlah semester program studi';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_mhs_semester_ins$$
CREATE TRIGGER trg_mhs_semester_ins
BEFORE INSERT ON mahasiswa
FOR EACH ROW
BEGIN
    DECLARE maks INT;
    SELECT jumlah_semester INTO maks FROM program_studi WHERE id = NEW.prodi_id;
    IF NEW.semester < 1 OR NEW.semester > maks THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Semester mahasiswa melebihi jumlah semester prodi';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_mhs_semester_upd$$
CREATE TRIGGER trg_mhs_semester_upd
BEFORE UPDATE ON mahasiswa
FOR EACH ROW
BEGIN
    DECLARE maks INT;
    SELECT jumlah_semester INTO maks FROM program_studi WHERE id = NEW.prodi_id;
    IF NEW.semester < 1 OR NEW.semester > maks THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Semester mahasiswa melebihi jumlah semester prodi';
    END IF;
END$$

-- Trigger log aktivitas materi & mata kuliah
DROP TRIGGER IF EXISTS trg_materi_log_ins$$
CREATE TRIGGER trg_materi_log_ins
AFTER INSERT ON materi
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'materi', 'TAMBAH', NEW.id,
            CONCAT('Menambah materi: ', NEW.judul));
END$$

DROP TRIGGER IF EXISTS trg_materi_log_upd$$
CREATE TRIGGER trg_materi_log_upd
AFTER UPDATE ON materi
FOR EACH ROW
BEGIN
    IF NEW.judul <> OLD.judul
       OR NEW.mata_kuliah_id <> OLD.mata_kuliah_id
       OR NEW.tahun_arsip <> OLD.tahun_arsip
       OR NEW.kategori_id <> OLD.kategori_id
       OR NEW.jenis_berkas <> OLD.jenis_berkas
       OR NEW.link_drive <> OLD.link_drive
       OR IFNULL(NEW.deskripsi, '') <> IFNULL(OLD.deskripsi, '') THEN
        INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
        VALUES (@studyhub_user, 'materi', 'UBAH', NEW.id,
                CONCAT('Mengubah materi: ', NEW.judul));
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_materi_log_del$$
CREATE TRIGGER trg_materi_log_del
AFTER DELETE ON materi
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'materi', 'HAPUS', OLD.id,
            CONCAT('Menghapus materi: ', OLD.judul));
END$$

DROP TRIGGER IF EXISTS trg_mk_log_ins$$
CREATE TRIGGER trg_mk_log_ins
AFTER INSERT ON mata_kuliah
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mata_kuliah', 'TAMBAH', NEW.id,
            CONCAT('Menambah mata kuliah: ', NEW.nama_mk));
END$$

DROP TRIGGER IF EXISTS trg_mk_log_upd$$
CREATE TRIGGER trg_mk_log_upd
AFTER UPDATE ON mata_kuliah
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mata_kuliah', 'UBAH', NEW.id,
            CONCAT('Mengubah mata kuliah: ', NEW.nama_mk));
END$$

DROP TRIGGER IF EXISTS trg_mk_log_del$$
CREATE TRIGGER trg_mk_log_del
AFTER DELETE ON mata_kuliah
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mata_kuliah', 'HAPUS', OLD.id,
            CONCAT('Menghapus mata kuliah: ', OLD.nama_mk));
END$$

-- Trigger log aktivitas mahasiswa & kategori (memakai npm)
DROP TRIGGER IF EXISTS trg_mhs_log_ins$$
CREATE TRIGGER trg_mhs_log_ins
AFTER INSERT ON mahasiswa
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mahasiswa', 'TAMBAH', NEW.id,
            CONCAT('Menambah mahasiswa: ', NEW.nama, ' (', NEW.npm, ')'));
END$$

DROP TRIGGER IF EXISTS trg_mhs_log_upd$$
CREATE TRIGGER trg_mhs_log_upd
AFTER UPDATE ON mahasiswa
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mahasiswa', 'UBAH', NEW.id,
            CONCAT('Mengubah mahasiswa: ', NEW.nama, ' (', NEW.npm, ')'));
END$$

DROP TRIGGER IF EXISTS trg_mhs_log_del$$
CREATE TRIGGER trg_mhs_log_del
AFTER DELETE ON mahasiswa
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'mahasiswa', 'HAPUS', OLD.id,
            CONCAT('Menghapus mahasiswa: ', OLD.nama, ' (', OLD.npm, ')'));
END$$

DROP TRIGGER IF EXISTS trg_kategori_log_ins$$
CREATE TRIGGER trg_kategori_log_ins
AFTER INSERT ON kategori
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'kategori', 'TAMBAH', NEW.id,
            CONCAT('Menambah kategori: ', NEW.nama_kategori));
END$$

DROP TRIGGER IF EXISTS trg_kategori_log_upd$$
CREATE TRIGGER trg_kategori_log_upd
AFTER UPDATE ON kategori
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'kategori', 'UBAH', NEW.id,
            CONCAT('Mengubah kategori: ', NEW.nama_kategori));
END$$

DROP TRIGGER IF EXISTS trg_kategori_log_del$$
CREATE TRIGGER trg_kategori_log_del
AFTER DELETE ON kategori
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'kategori', 'HAPUS', OLD.id,
            CONCAT('Menghapus kategori: ', OLD.nama_kategori));
END$$

DELIMITER ;

-- Log aktivitas tambah & hapus berkas pada koleksi_pribadi
DROP TRIGGER IF EXISTS trg_koleksi_log_ins$$
CREATE TRIGGER trg_koleksi_log_ins
AFTER INSERT ON koleksi_pribadi
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'koleksi_pribadi', 'TAMBAH', NEW.id,
            CONCAT('Menambah koleksi pribadi: ', NEW.nama_file_asli));
END$$

DROP TRIGGER IF EXISTS trg_koleksi_log_del$$
CREATE TRIGGER trg_koleksi_log_del
AFTER DELETE ON koleksi_pribadi
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas (pelaku_id, tabel, aksi, data_id, keterangan)
    VALUES (@studyhub_user, 'koleksi_pribadi', 'HAPUS', OLD.id,
            CONCAT('Menghapus koleksi pribadi: ', OLD.nama_file_asli));
END$$

-- Menambahkan kolom role dan prodi_id
ALTER TABLE users
ADD COLUMN role ENUM('admin') NOT NULL DEFAULT 'admin',
ADD COLUMN prodi_id INT NULL;

-- Menghubungkan akun Admin dengan tabel program_studi
ALTER TABLE users
ADD CONSTRAINT fk_users_prodi
FOREIGN KEY (prodi_id) REFERENCES program_studi(id)
ON UPDATE CASCADE
ON DELETE RESTRICT;

-- update users admin menjadi admin MI
UPDATE users
SET nama = 'Admin MI',
    username = 'admin',
    role = 'admin',
    prodi_id = 1
WHERE id = 1;

-- menambahkan admin
INSERT INTO users (nama, username, password, role, prodi_id)
VALUES
(
    'Admin IK',
    'admin_ik',
    'Passhword setiap akun disimpan dalam bentuk hash',
    'admin',
    2
),
(
    'Admin SI',
    'admin_si',
    'Passhword setiap akun disimpan dalam bentuk hash',
    'admin',
    3
);

-- Pengecekan akhir tabel & trigger
SHOW TABLES;
SHOW TRIGGERS;

-- Cek data master program studi & batas semesternya
SELECT * FROM program_studi;

-- Cek data mata kuliah beserta relasi prodi
SELECT * FROM mata_kuliah;

-- Cek data materi yang sudah terhubung ke kategori_id
SELECT * FROM materi;

-- Cek hasil gabungan materi lengkap melalui view
SELECT * FROM v_materi_lengkap;

-- Cek tabel mahasiswa & akun admin di users
SELECT * FROM mahasiswa;
SELECT * FROM users;

-- Cek tabel fitur interaksi, riwayat & log aktivitas
SELECT * FROM materi_favorit;
SELECT * FROM riwayat_akses;
SELECT * FROM forum_postingan;
SELECT * FROM forum_balasan;
SELECT * FROM ulasan_materi;
SELECT * FROM log_aktivitas;

-- Cek daftar tabel/view dan trigger aktif di database
SHOW TABLES;
SHOW TRIGGERS;