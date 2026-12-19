-- Kosan Acumalaka: impor lewat phpMyAdmin (tab Import) atau: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS kosan_acumalaka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kosan_acumalaka;
DROP TABLE IF EXISTS tagihan, sewa, kamar, pengguna;

CREATE TABLE pengguna (
  id_pengguna  INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  email        VARCHAR(100) NOT NULL UNIQUE,
  no_hp        VARCHAR(20)  NOT NULL,
  kata_sandi   VARCHAR(255) NOT NULL,
  peran        ENUM('calon','penghuni','pemilik') NOT NULL DEFAULT 'calon',
  kode_kamar   VARCHAR(20) NULL
) ENGINE=InnoDB;

CREATE TABLE kamar (
  id_kamar      INT AUTO_INCREMENT PRIMARY KEY,
  nomor_kamar   VARCHAR(10) NOT NULL UNIQUE,
  tipe_kamar    VARCHAR(50) NOT NULL,
  harga_bulanan DECIMAL(12,0) NOT NULL CHECK (harga_bulanan > 0),
  fasilitas     TEXT NOT NULL,
  foto_kamar    VARCHAR(255) NULL,
  status_kamar  ENUM('tersedia','ditempati','perbaikan') NOT NULL DEFAULT 'tersedia',
  kode_akses    VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE sewa (
  id_sewa         INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna     INT NOT NULL,
  id_kamar        INT NOT NULL,
  tanggal_mulai   DATE NOT NULL,
  tanggal_selesai DATE NULL,
  status_sewa     ENUM('aktif','selesai') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON UPDATE CASCADE,
  FOREIGN KEY (id_kamar)    REFERENCES kamar(id_kamar)       ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tagihan (
  id_tagihan        INT AUTO_INCREMENT PRIMARY KEY,
  id_sewa           INT NOT NULL,
  bulan_tahun       CHAR(7) NOT NULL COMMENT 'format YYYY-MM',
  jumlah_bayar      DECIMAL(12,0) NOT NULL,
  metode_pembayaran ENUM('cash','va') NULL,
  status_bayar      ENUM('belum','menunggu','lunas','terlambat') NOT NULL DEFAULT 'belum',
  tanggal_bayar     DATE NULL,
  bukti_bayar       VARCHAR(255) NULL,
  catatan_pemilik   VARCHAR(255) NULL,
  UNIQUE KEY uq_sewa_bulan (id_sewa, bulan_tahun),
  FOREIGN KEY (id_sewa) REFERENCES sewa(id_sewa) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Data awal. Login pemilik: pemilik@kosan.test / admin123 | penghuni: budi@kosan.test / penghuni123
INSERT INTO pengguna (nama_lengkap,email,no_hp,kata_sandi,peran,kode_kamar) VALUES
('Bu Rahayu','pemilik@kosan.test','081200000001','$2b$12$JwjGuOvu/jpGRdInLwKogeJYQc52216Cy2wo/Eo8B87gvjyOin76S','pemilik',NULL),
('Budi Santoso','budi@kosan.test','081200000002','$2b$12$bCGxNUr1W.lvICGHFKrY.u8VgEhTx5X.OpmCffc921I08dBGmgdtG','penghuni','KOS-A101');

INSERT INTO kamar (nomor_kamar,tipe_kamar,harga_bulanan,fasilitas,status_kamar,kode_akses) VALUES
('101','Standar',850000,'Kasur, Lemari, Kipas angin, Kamar mandi luar','ditempati','KOS-A101'),
('102','Standar',850000,'Kasur, Lemari, Kipas angin, Kamar mandi luar','tersedia','KOS-A102'),
('103','Ekonomi',600000,'Kasur, Lemari, Kipas angin','tersedia','KOS-C103'),
('201','Premium',1350000,'AC, Kasur, Lemari, Meja kerja, Kamar mandi dalam, WiFi','tersedia','KOS-B201'),
('202','Premium',1350000,'AC, Kasur, Lemari, Meja kerja, Kamar mandi dalam, WiFi','tersedia','KOS-B202'),
('203','Ekonomi',600000,'Kasur, Lemari, Kipas angin','perbaikan','KOS-C203');

INSERT INTO sewa (id_pengguna,id_kamar,tanggal_mulai,status_sewa) VALUES (2,1,'2026-09-01','aktif');

INSERT INTO tagihan (id_sewa,bulan_tahun,jumlah_bayar,metode_pembayaran,status_bayar,tanggal_bayar) VALUES
(1,'2026-09',850000,'cash','lunas','2026-09-03'),
(1,'2026-10',850000,'va','lunas','2026-10-08'),
(1,'2026-11',850000,NULL,'belum',NULL);
