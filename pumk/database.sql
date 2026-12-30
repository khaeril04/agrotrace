-- Database: db_perjadin_brmp
-- Balai Besar Penerapan Modernisasi Pertanian (BRMP) Gorontalo
-- Sistem Jadwal Perjalanan Dinas

CREATE DATABASE IF NOT EXISTS db_perjadin_brmp DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE db_perjadin_brmp;

-- Tabel pegawai ASN
CREATE TABLE IF NOT EXISTS pegawai (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nip VARCHAR(30) NOT NULL UNIQUE,
  pangkat_golongan VARCHAR(30) NOT NULL,
  jabatan VARCHAR(100) NOT NULL,
  unit_kerja VARCHAR(100) DEFAULT 'BRMP Gorontalo',
  no_hp VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel users / login
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  level ENUM('admin','kepala_balai','pj','pegawai') NOT NULL,
  pegawai_id INT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel program & kegiatan
CREATE TABLE IF NOT EXISTS program_kegiatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL,
  nama_program VARCHAR(150) NOT NULL,
  nama_kegiatan VARCHAR(150) NOT NULL,
  tahun_anggaran YEAR NOT NULL,
  pagu DECIMAL(15,2) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel jadwal perjalanan dinas (1 baris = 1 orang perjalanan)
CREATE TABLE IF NOT EXISTS jadwal_dinas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  program_id INT NOT NULL,
  pegawai_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  nip VARCHAR(30) NOT NULL,
  pangkat_golongan VARCHAR(30) NOT NULL,
  dari_lokasi VARCHAR(150) NOT NULL COMMENT 'lokasi sekarang',
  tujuan VARCHAR(150) NOT NULL COMMENT 'lokasi tujuan dinas',
  tgl_berangkat DATE NOT NULL,
  lama_hari INT NOT NULL,
  uang_transport DECIMAL(12,2) DEFAULT 0,
  akomodasi DECIMAL(12,2) DEFAULT 0,
  uang_harian DECIMAL(12,2) DEFAULT 0,
  jumlah DECIMAL(15,2) DEFAULT 0,
  ttd_nama VARCHAR(100) DEFAULT '',
  ttd_nip VARCHAR(30) DEFAULT '',
  ttd_jabatan VARCHAR(100) DEFAULT 'Kepala Balai',
  status ENUM('diajukan','disetujui','ditolak','revisi') DEFAULT 'diajukan',
  catatan_kepala TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (program_id) REFERENCES program_kegiatan(id) ON DELETE RESTRICT,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data awal pegawai
INSERT INTO pegawai (nama, nip, pangkat_golongan, jabatan, unit_kerja, no_hp) VALUES
('Dr. Ir. H. Mohamad Sjarif, M.Si', '19680512 199403 1 001', 'Pembina Utama Muda / IV-c', 'Kepala Balai', 'BRMP Gorontalo', '081340000001'),
('Ir. Fatma Yunus, M.Si', '19750320 200501 2 001', 'Pembina / IV-a', 'Penanggung Jawab Program Diseminasi', 'BRMP Gorontalo', '081340000002'),
('Andi Kadir, S.ST', '19880615 201001 1 002', 'Penata / III-c', 'Teknisi Litkayasa', 'BRMP Gorontalo', '081340000003'),
('Rina Saleh, S.P., M.Si', '19900110 201903 2 001', 'Penata Muda Tk.I / III-b', 'Penyuluh Pertanian', 'BRMP Gorontalo', '081340000004'),
('Yusuf Djafar, A.Md', '19851205 200901 1 003', 'Penata Muda / III-a', 'Pengadministrasi Keuangan', 'BRMP Gorontalo', '081340000005');

-- Data awal program kegiatan
INSERT INTO program_kegiatan (kode, nama_program, nama_kegiatan, tahun_anggaran, pagu) VALUES
('PRG-2026-01', 'Modernisasi Pertanian', 'Diseminasi Alsintan & Digital Farming', 2026, 500000000),
('PRG-2026-02', 'Perbenihan & Budidaya', 'Pendampingan Petani Penangkar', 2026, 350000000),
('PRG-2026-03', 'Layanan & Administrasi', 'Monitoring Evaluasi Kegiatan Balai', 2026, 200000000);

-- Users awal (password = username + 123, contoh admin123)
-- hash dibuat dengan password_hash('xxx', PASSWORD_DEFAULT)
-- Berikut hash untuk: admin123, kepala123, pj123, pegawai123
INSERT INTO users (username, password, nama, level, pegawai_id) VALUES
('admin', '$2y$10$y4U1mwxrRpzaAWS3PpUU.eCsOKJV2EBIcKH0wvx.4ucCy9Hjsz6oa', 'Administrator', 'admin', NULL),
('kepala', '$2y$10$rkjz1po.lvAT6jGVsPr/b.Wi.REcgGjA2W.fGZgNXSb3WuyL3PQwS', 'Kepala Balai', 'kepala_balai', 1),
('pj1', '$2y$10$ipM5kf/U7Q8pH8RMqLidUeHtkztTihRpQXr5ZqOK0iRSrMPw05AMG', 'PJ Diseminasi', 'pj', 2),
('pegawai1', '$2y$10$5OWaliN.8QuuL4ymQ6SS2uiGrlu9r4ymX98/c90PNHo2CzXBWJP8i', 'Andi Kadir', 'pegawai', 3);
