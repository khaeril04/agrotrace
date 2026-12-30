-- 2026-12-28: Tambah tahap status "Dana Sudah Ada" sebelum "Selesai".
ALTER TABLE `surat`
  MODIFY COLUMN `status` ENUM(
    'Diterima Dikeuangan',
    'Diproses Dikeuangan',
    'Terbit SPBY',
    'Validasi PPK',
    'Cetak Kwitansi',
    'Proses Pencairan',
    'Dana Sudah Ada',
    'Selesai'
  ) NOT NULL;
