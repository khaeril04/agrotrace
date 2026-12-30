-- =====================================================================
-- SIPAGU — Skema & data contoh SQLite (alternatif tanpa server MySQL)
-- Berkas ini dipakai otomatis oleh src/db.php saat driver = sqlite.
-- =====================================================================

PRAGMA foreign_keys = OFF;
DROP TABLE IF EXISTS pengajuan_riwayat;
DROP TABLE IF EXISTS pengajuan_item;
DROP TABLE IF EXISTS pengajuan;
DROP TABLE IF EXISTS rab_item;
DROP TABLE IF EXISTS realisasi_fisik;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS kegiatan;
PRAGMA foreign_keys = ON;

CREATE TABLE realisasi_fisik (
  id TEXT NOT NULL PRIMARY KEY,
  kegiatan_id TEXT NOT NULL,
  pengajuan_id TEXT NULL,
  tanggal TEXT NOT NULL,
  uraian TEXT NOT NULL,
  jumlah INTEGER NOT NULL,
  catatan TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  FOREIGN KEY (kegiatan_id) REFERENCES kegiatan (id) ON DELETE RESTRICT,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE RESTRICT
);

CREATE TABLE user (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  idRole INTEGER NOT NULL DEFAULT 3,
  is_active INTEGER NOT NULL DEFAULT 1,
  additional_roles TEXT NOT NULL DEFAULT '0',
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  nama TEXT NOT NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  last_login TEXT NULL
);

CREATE TABLE user_roles (
  user_id INTEGER NOT NULL,
  role TEXT NOT NULL,
  PRIMARY KEY (user_id, role),
  FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
);

CREATE TABLE kegiatan (
  id TEXT NOT NULL PRIMARY KEY,
  tahun INTEGER NOT NULL DEFAULT 2026,
  kode TEXT NOT NULL,
  nama TEXT NOT NULL,
  pjid INTEGER NOT NULL DEFAULT 0,
  pumkid INTEGER NOT NULL DEFAULT 0,
  penanggung_jawab TEXT NOT NULL,
  sumber_dana TEXT NOT NULL DEFAULT '',
  pagu INTEGER NOT NULL,
  asal TEXT NOT NULL DEFAULT 'sipagu',
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  UNIQUE (tahun, kode)
);

CREATE TABLE rab_item (
  id TEXT NOT NULL PRIMARY KEY,
  kegiatan_id TEXT NOT NULL,
  kode TEXT NOT NULL,
  uraian TEXT NOT NULL,
  volume REAL NOT NULL,
  satuan TEXT NOT NULL,
  harga_satuan INTEGER NOT NULL,
  urutan INTEGER NOT NULL DEFAULT 0,
  UNIQUE (kegiatan_id, kode),
  FOREIGN KEY (kegiatan_id) REFERENCES kegiatan (id) ON DELETE CASCADE
);

CREATE TABLE pengajuan (
  id TEXT NOT NULL PRIMARY KEY,
  kegiatan_id TEXT NOT NULL,
  nomor_surat TEXT NOT NULL,
  tanggal TEXT NOT NULL,
  perihal TEXT NOT NULL,
  file_pengajuan TEXT NOT NULL DEFAULT '',
  jenis TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'diajukan' CHECK (status IN ('diajukan', 'dicairkan', 'ditolak')),
  catatan TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  FOREIGN KEY (kegiatan_id) REFERENCES kegiatan (id) ON DELETE RESTRICT
);

CREATE TABLE pengajuan_item (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  pengajuan_id TEXT NOT NULL,
  rab_item_id TEXT NULL,
  kode TEXT NOT NULL,
  uraian TEXT NOT NULL,
  satuan TEXT NOT NULL,
  harga_satuan INTEGER NOT NULL,
  volume REAL NOT NULL,
  subtotal INTEGER NOT NULL,
  urutan INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE CASCADE,
  FOREIGN KEY (rab_item_id) REFERENCES rab_item (id) ON DELETE SET NULL
);

CREATE TABLE pengajuan_riwayat (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  pengajuan_id TEXT NOT NULL,
  status TEXT NOT NULL CHECK (status IN ('diajukan', 'dicairkan', 'ditolak')),
  catatan TEXT NOT NULL DEFAULT '',
  waktu TEXT NOT NULL,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE CASCADE
);

CREATE INDEX idx_rf_kegiatan ON realisasi_fisik (kegiatan_id, tanggal);
CREATE INDEX idx_rf_pengajuan ON realisasi_fisik (pengajuan_id);
CREATE INDEX idx_pengajuan_kegiatan ON pengajuan (kegiatan_id);
CREATE INDEX idx_pengajuan_tanggal ON pengajuan (tanggal, created_at);
CREATE INDEX idx_pi_pengajuan ON pengajuan_item (pengajuan_id);
CREATE INDEX idx_pi_rab ON pengajuan_item (rab_item_id);
CREATE INDEX idx_riwayat_pengajuan ON pengajuan_riwayat (pengajuan_id, waktu);

INSERT INTO user (idRole, is_active, additional_roles, username, password, nama, created_at, updated_at) VALUES (1, 1, '0', 'admin', '$2y$12$0apwG6DiSGA778pDwWBBg.HuJ88T8BDeNHHwTqUiY8MFW3CJdT3qm', 'Bendahara Pengeluaran', '2026-12-24 22:00:00.000000', '2026-12-24 22:00:00.000000');
INSERT INTO user_roles (user_id, role) SELECT id, 'bendahara' FROM user WHERE username = 'admin';
INSERT INTO user_roles (user_id, role) SELECT id, 'administrator' FROM user WHERE username = 'admin';
INSERT INTO kegiatan (id, tahun, kode, nama, penanggung_jawab, sumber_dana, pagu, created_at, updated_at) VALUES ('keg-1', 2026, '1.01.02', 'Pengembangan Kawasan Hortikultura', 'Ir. Budi Santoso, M.P.', 'APBN — DIPA 2026', 1250000000, '2026-01-05 08:00:00.000000', '2026-01-05 08:00:00.000000');
INSERT INTO kegiatan (id, tahun, kode, nama, penanggung_jawab, sumber_dana, pagu, created_at, updated_at) VALUES ('keg-2', 2026, '1.02.01', 'Penyuluhan dan Pendampingan Petani', 'Siti Aminah, S.P., M.Si.', 'APBN — DIPA 2026', 480000000, '2026-01-06 08:30:00.000000', '2026-01-06 08:30:00.000000');
INSERT INTO kegiatan (id, tahun, kode, nama, penanggung_jawab, sumber_dana, pagu, created_at, updated_at) VALUES ('keg-3', 2026, '1.03.02', 'Optimalisasi Sarana Prasarana Pertanian', 'Dedi Kurniawan, S.T.', 'APBN — DIPA 2026', 860000000, '2026-01-07 09:00:00.000000', '2026-01-07 09:00:00.000000');
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-1', 'keg-1', '1.1', 'Bibit hortikultura unggul', 1500, 'bibit', 45000, 1);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-2', 'keg-1', '1.2', 'Pupuk organik dan input produksi', 600, 'sak', 185000, 2);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-3', 'keg-1', '1.3', 'Pembangunan rumah pembibitan (screen house)', 2, 'unit', 175000000, 3);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-4', 'keg-1', '1.4', 'Pelatihan budidaya hortikultura', 4, 'angkatan', 37500000, 4);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-5', 'keg-1', '1.5', 'Alat mesin pertanian (hand tractor)', 6, 'unit', 42000000, 5);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-6', 'keg-1', '1.6', 'Operasional pendampingan lapangan', 12, 'bulan', 18000000, 6);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-1-7', 'keg-1', '1.7', 'Sarana irigasi tetes', 20, 'unit', 5175000, 7);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-1', 'keg-2', '2.1', 'Honorarium narasumber pelatihan', 40, 'OJ', 900000, 1);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-2', 'keg-2', '2.2', 'Pengadaan modul dan bahan ajar', 500, 'eksemplar', 65000, 2);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-3', 'keg-2', '2.3', 'Sewa transportasi dan akomodasi peserta', 8, 'kegiatan', 22500000, 3);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-4', 'keg-2', '2.4', 'Konsumsi kegiatan penyuluhan', 1200, 'orang', 35000, 4);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-5', 'keg-2', '2.5', 'Penguatan kelembagaan kelompok tani', 20, 'kelompok', 4500000, 5);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-6', 'keg-2', '2.6', 'Publikasi dan dokumentasi kegiatan', 12, 'bulan', 3000000, 6);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-2-7', 'keg-2', '2.7', 'Pemantauan dan evaluasi lapangan', 10, 'kali', 6350000, 7);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-3-1', 'keg-3', '3.1', 'Rehabilitasi jaringan irigasi tersier', 2000, 'meter', 150000, 1);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-3-2', 'keg-3', '3.2', 'Pengadaan pompa air sumur dangkal', 10, 'unit', 28500000, 2);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-3-3', 'keg-3', '3.3', 'Pembangunan jalan usaha tani', 1200, 'meter', 125000, 3);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-3-4', 'keg-3', '3.4', 'Pengadaan tenda dan perlengkapan lapangan', 25, 'unit', 2400000, 4);
INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES ('rab-3-5', 'keg-3', '3.5', 'Pemeliharaan rutin jaringan irigasi', 10, 'bulan', 6500000, 5);
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-1', 'keg-1', '021/SP-HOR/II/2026', '2026-02-12', 'Penyediaan bibit dan input produksi tahap I', 'dicairkan', '', '2026-02-12 09:10:00.000000', '2026-02-16 13:40:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-2', 'keg-1', '058/SP-HOR/III/2026', '2026-03-18', 'Pembangunan screen house dan pengadaan hand tractor tahap I', 'dicairkan', '', '2026-03-18 10:15:00.000000', '2026-03-24 14:20:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-3', 'keg-1', '074/SP-HOR/IV/2026', '2026-04-22', 'Pelatihan budidaya hortikultura angkatan I–II', 'dicairkan', '', '2026-04-22 09:05:00.000000', '2026-04-28 11:30:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-4', 'keg-1', '101/SP-HOR/VI/2026', '2026-06-05', 'Sarana irigasi tetes dan operasional pendampingan', 'dicairkan', '', '2026-06-05 08:50:00.000000', '2026-06-11 15:10:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-5', 'keg-1', '188/SP-HOR/XI/2026', '2026-11-09', 'Pelatihan budidaya hortikultura angkatan III dan input produksi', 'diajukan', '', '2026-11-09 10:30:00.000000', '2026-11-09 10:30:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-6', 'keg-1', '212/SP-HOR/XII/2026', '2026-12-18', 'Pengadaan hand tractor tahap II dan irigasi tetes', 'diajukan', '', '2026-12-18 09:45:00.000000', '2026-12-18 09:45:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-7', 'keg-2', '014/SP-PNY/III/2026', '2026-03-03', 'Pelaksanaan penyuluhan triwulan I', 'dicairkan', '', '2026-03-03 09:20:00.000000', '2026-03-09 13:15:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-8', 'keg-2', '097/SP-PNY/VI/2026', '2026-06-15', 'Penguatan kelembagaan kelompok tani tahap I', 'dicairkan', '', '2026-06-15 10:00:00.000000', '2026-06-19 14:05:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-9', 'keg-2', '176/SP-PNY/X/2026', '2026-10-20', 'Pengadaan modul tambahan dan honor narasumber', 'ditolak', 'Ditolak karena jadwal pelatihan diundur ke tahun anggaran berikutnya.', '2026-10-20 10:05:00.000000', '2026-10-23 11:20:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-10', 'keg-2', '184/SP-PNY/XI/2026', '2026-11-04', 'Penyuluhan triwulan IV dan penguatan kelompok tani', 'dicairkan', '', '2026-11-04 09:30:00.000000', '2026-11-10 13:50:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-11', 'keg-2', '196/SP-PNY/XII/2026', '2026-12-08', 'Monitoring, evaluasi, dan publikasi akhir tahun', 'diajukan', '', '2026-12-08 11:10:00.000000', '2026-12-08 11:10:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-12', 'keg-2', '218/SP-PNY/XII/2026', '2026-12-21', 'Honor narasumber dan modul pelatihan Desember', 'diajukan', '', '2026-12-21 09:25:00.000000', '2026-12-21 09:25:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-13', 'keg-3', '019/SP-SRP/II/2026', '2026-02-20', 'Rehabilitasi jaringan irigasi tersier ruas I', 'dicairkan', '', '2026-02-20 08:40:00.000000', '2026-02-26 14:30:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-14', 'keg-3', '089/SP-SRP/V/2026', '2026-05-22', 'Pengadaan pompa air dan tenda lapangan', 'dicairkan', '', '2026-05-22 09:55:00.000000', '2026-05-28 13:05:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-15', 'keg-3', '142/SP-SRP/VIII/2026', '2026-08-14', 'Pembangunan jalan usaha tani dan pemeliharaan irigasi', 'dicairkan', '', '2026-08-14 10:25:00.000000', '2026-08-19 15:00:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-16', 'keg-3', '204/SP-SRP/XII/2026', '2026-12-10', 'Rehabilitasi jaringan irigasi tersier ruas II', 'diajukan', '', '2026-12-10 08:35:00.000000', '2026-12-10 08:35:00.000000');
INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, status, catatan, created_at, updated_at) VALUES ('pg-17', 'keg-3', '215/SP-SRP/XII/2026', '2026-12-22', 'Pengadaan pompa air tahap II dan perlengkapan lapangan', 'diajukan', '', '2026-12-22 10:40:00.000000', '2026-12-22 10:40:00.000000');
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-1', 'rab-1-1', '1.1', 'Bibit hortikultura unggul', 'bibit', 45000, 700, 31500000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-1', 'rab-1-2', '1.2', 'Pupuk organik dan input produksi', 'sak', 185000, 250, 46250000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-2', 'rab-1-3', '1.3', 'Pembangunan rumah pembibitan (screen house)', 'unit', 175000000, 1, 175000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-2', 'rab-1-5', '1.5', 'Alat mesin pertanian (hand tractor)', 'unit', 42000000, 2, 84000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-3', 'rab-1-4', '1.4', 'Pelatihan budidaya hortikultura', 'angkatan', 37500000, 2, 75000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-4', 'rab-1-7', '1.7', 'Sarana irigasi tetes', 'unit', 5175000, 12, 62100000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-4', 'rab-1-6', '1.6', 'Operasional pendampingan lapangan', 'bulan', 18000000, 5, 90000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-5', 'rab-1-4', '1.4', 'Pelatihan budidaya hortikultura', 'angkatan', 37500000, 1, 37500000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-5', 'rab-1-2', '1.2', 'Pupuk organik dan input produksi', 'sak', 185000, 100, 18500000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-6', 'rab-1-5', '1.5', 'Alat mesin pertanian (hand tractor)', 'unit', 42000000, 2, 84000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-6', 'rab-1-7', '1.7', 'Sarana irigasi tetes', 'unit', 5175000, 8, 41400000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-7', 'rab-2-3', '2.3', 'Sewa transportasi dan akomodasi peserta', 'kegiatan', 22500000, 2, 45000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-7', 'rab-2-4', '2.4', 'Konsumsi kegiatan penyuluhan', 'orang', 35000, 300, 10500000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-7', 'rab-2-2', '2.2', 'Pengadaan modul dan bahan ajar', 'eksemplar', 65000, 150, 9750000, 3);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-8', 'rab-2-5', '2.5', 'Penguatan kelembagaan kelompok tani', 'kelompok', 4500000, 8, 36000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-8', 'rab-2-6', '2.6', 'Publikasi dan dokumentasi kegiatan', 'bulan', 3000000, 4, 12000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-9', 'rab-2-2', '2.2', 'Pengadaan modul dan bahan ajar', 'eksemplar', 65000, 300, 19500000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-9', 'rab-2-1', '2.1', 'Honorarium narasumber pelatihan', 'OJ', 900000, 20, 18000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-10', 'rab-2-3', '2.3', 'Sewa transportasi dan akomodasi peserta', 'kegiatan', 22500000, 2, 45000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-10', 'rab-2-4', '2.4', 'Konsumsi kegiatan penyuluhan', 'orang', 35000, 350, 12250000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-10', 'rab-2-5', '2.5', 'Penguatan kelembagaan kelompok tani', 'kelompok', 4500000, 6, 27000000, 3);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-11', 'rab-2-7', '2.7', 'Pemantauan dan evaluasi lapangan', 'kali', 6350000, 5, 31750000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-11', 'rab-2-6', '2.6', 'Publikasi dan dokumentasi kegiatan', 'bulan', 3000000, 3, 9000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-12', 'rab-2-1', '2.1', 'Honorarium narasumber pelatihan', 'OJ', 900000, 16, 14400000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-12', 'rab-2-2', '2.2', 'Pengadaan modul dan bahan ajar', 'eksemplar', 65000, 200, 13000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-13', 'rab-3-1', '3.1', 'Rehabilitasi jaringan irigasi tersier', 'meter', 150000, 800, 120000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-14', 'rab-3-2', '3.2', 'Pengadaan pompa air sumur dangkal', 'unit', 28500000, 6, 171000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-14', 'rab-3-4', '3.4', 'Pengadaan tenda dan perlengkapan lapangan', 'unit', 2400000, 15, 36000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-15', 'rab-3-3', '3.3', 'Pembangunan jalan usaha tani', 'meter', 125000, 650, 81250000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-15', 'rab-3-5', '3.5', 'Pemeliharaan rutin jaringan irigasi', 'bulan', 6500000, 4, 26000000, 2);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-16', 'rab-3-1', '3.1', 'Rehabilitasi jaringan irigasi tersier', 'meter', 150000, 700, 105000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-17', 'rab-3-2', '3.2', 'Pengadaan pompa air sumur dangkal', 'unit', 28500000, 4, 114000000, 1);
INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES ('pg-17', 'rab-3-4', '3.4', 'Pengadaan tenda dan perlengkapan lapangan', 'unit', 2400000, 10, 24000000, 2);
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-1', 'diajukan', 'Pengajuan dibuat', '2026-02-12 09:10:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-1', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-02-16 13:40:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-2', 'diajukan', 'Pengajuan dibuat', '2026-03-18 10:15:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-2', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-03-24 14:20:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-3', 'diajukan', 'Pengajuan dibuat', '2026-04-22 09:05:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-3', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-04-28 11:30:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-4', 'diajukan', 'Pengajuan dibuat', '2026-06-05 08:50:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-4', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-06-11 15:10:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-5', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-11-09 10:30:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-6', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-12-18 09:45:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-7', 'diajukan', 'Pengajuan dibuat', '2026-03-03 09:20:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-7', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-03-09 13:15:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-8', 'diajukan', 'Pengajuan dibuat', '2026-06-15 10:00:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-8', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-06-19 14:05:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-9', 'diajukan', 'Pengajuan dibuat', '2026-10-20 10:05:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-9', 'ditolak', 'Jadwal pelatihan diundur ke tahun anggaran berikutnya', '2026-10-23 11:20:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-10', 'diajukan', 'Pengajuan dibuat', '2026-11-04 09:30:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-10', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-11-10 13:50:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-11', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-12-08 11:10:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-12', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-12-21 09:25:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-13', 'diajukan', 'Pengajuan dibuat', '2026-02-20 08:40:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-13', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-02-26 14:30:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-14', 'diajukan', 'Pengajuan dibuat', '2026-05-22 09:55:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-14', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-05-28 13:05:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-15', 'diajukan', 'Pengajuan dibuat', '2026-08-14 10:25:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-15', 'dicairkan', 'Dana dicairkan melalui SP2D', '2026-08-19 15:00:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-16', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-12-10 08:35:00.000000');
INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES ('pg-17', 'diajukan', 'Pengajuan dibuat, menunggu verifikasi', '2026-12-22 10:40:00.000000');
