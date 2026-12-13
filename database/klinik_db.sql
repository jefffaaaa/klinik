-- =====================================================================
--  KLINIK_DB : Sistem Informasi Klinik
--  DBMS      : PostgreSQL 12 atau lebih baru
--  Isi       : struktur tabel (CREATE + ALTER) dan data uji (INSERT)
--  Cara pakai: buka database klinik_db di pgAdmin > Query Tool,
--              buka file ini, lalu klik Execute (F5).
-- =====================================================================

-- Hapus tabel lama (urutan dari tabel anak ke tabel induk) agar file aman dijalankan ulang
DROP TABLE IF EXISTS resep       CASCADE;
DROP TABLE IF EXISTS pemeriksaan CASCADE;
DROP TABLE IF EXISTS pendaftaran CASCADE;
DROP TABLE IF EXISTS obat        CASCADE;
DROP TABLE IF EXISTS pasien      CASCADE;
DROP TABLE IF EXISTS dokter      CASCADE;
DROP TABLE IF EXISTS poli        CASCADE;



-- Tabel poli (unit pelayanan)
CREATE TABLE poli (
    id_poli    INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_poli  VARCHAR(50) NOT NULL UNIQUE,
    ruangan    VARCHAR(30) NOT NULL
);

-- Tabel dokter (setiap dokter bertugas pada satu poli)
CREATE TABLE dokter (
    id_dokter      INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_dokter    VARCHAR(100) NOT NULL,
    jenis_kelamin  CHAR(1)      NOT NULL CHECK (jenis_kelamin IN ('L','P')),
    no_sip         VARCHAR(30)  NOT NULL UNIQUE,
    no_telp        VARCHAR(15),
    id_poli        INTEGER      NOT NULL,
    CONSTRAINT fk_dokter_poli FOREIGN KEY (id_poli)
        REFERENCES poli (id_poli) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Tabel pasien
CREATE TABLE pasien (
    id_pasien       INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    no_rm           VARCHAR(10)  NOT NULL UNIQUE,
    nama_pasien     VARCHAR(100) NOT NULL,
    jenis_kelamin   CHAR(1)      NOT NULL CHECK (jenis_kelamin IN ('L','P')),
    tanggal_lahir   DATE         NOT NULL,
    alamat          TEXT         NOT NULL,
    no_telp         VARCHAR(15),
    golongan_darah  VARCHAR(2)   CHECK (golongan_darah IN ('A','B','AB','O'))
);

-- Tabel obat
CREATE TABLE obat (
    id_obat    INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_obat  VARCHAR(100)  NOT NULL UNIQUE,
    satuan     VARCHAR(20)   NOT NULL,
    harga      NUMERIC(12,2) NOT NULL,
    stok       INTEGER       NOT NULL DEFAULT 0
);

-- Tabel pendaftaran (satu baris = satu kunjungan pasien ke satu dokter)
CREATE TABLE pendaftaran (
    id_pendaftaran  INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_pasien       INTEGER     NOT NULL,
    id_dokter       INTEGER     NOT NULL,
    tanggal_daftar  DATE        NOT NULL DEFAULT CURRENT_DATE,
    keluhan         TEXT        NOT NULL,
    status          VARCHAR(15) NOT NULL DEFAULT 'Menunggu'
        CHECK (status IN ('Menunggu','Diperiksa','Selesai','Batal')),
    CONSTRAINT fk_daftar_pasien FOREIGN KEY (id_pasien)
        REFERENCES pasien (id_pasien) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_daftar_dokter FOREIGN KEY (id_dokter)
        REFERENCES dokter (id_dokter) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Tabel pemeriksaan (hasil pemeriksaan dari satu pendaftaran, relasi 1 : 1)
CREATE TABLE pemeriksaan (
    id_pemeriksaan      INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_pendaftaran      INTEGER       NOT NULL UNIQUE,
    diagnosa            VARCHAR(200)  NOT NULL,
    tindakan            VARCHAR(200),
    tekanan_darah       VARCHAR(10),
    suhu_badan          NUMERIC(3,1),
    biaya_pemeriksaan   NUMERIC(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_periksa_daftar FOREIGN KEY (id_pendaftaran)
        REFERENCES pendaftaran (id_pendaftaran) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Tabel resep (detail obat pada satu pemeriksaan, relasi M : N pemeriksaan - obat)
CREATE TABLE resep (
    id_resep        INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_pemeriksaan  INTEGER      NOT NULL,
    id_obat         INTEGER      NOT NULL,
    jumlah          INTEGER      NOT NULL CHECK (jumlah > 0),
    aturan_pakai    VARCHAR(100) NOT NULL,
    CONSTRAINT uq_resep UNIQUE (id_pemeriksaan, id_obat),
    CONSTRAINT fk_resep_periksa FOREIGN KEY (id_pemeriksaan)
        REFERENCES pemeriksaan (id_pemeriksaan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_resep_obat FOREIGN KEY (id_obat)
        REFERENCES obat (id_obat) ON UPDATE CASCADE ON DELETE RESTRICT
);



-- a. Menambah kolom email pada tabel pasien
ALTER TABLE pasien ADD COLUMN email VARCHAR(100);

-- b. Menambah aturan agar harga dan stok obat tidak boleh negatif
ALTER TABLE obat ADD CONSTRAINT ck_obat_harga_stok CHECK (harga >= 0 AND stok >= 0);

-- c. Memperbesar panjang kolom no_telp pada tabel dokter
ALTER TABLE dokter ALTER COLUMN no_telp TYPE VARCHAR(20);

-- d. Menambah indeks untuk mempercepat pencarian nama pasien
CREATE INDEX idx_pasien_nama ON pasien (nama_pasien);



-- poli : 10 baris
INSERT INTO poli (nama_poli, ruangan) VALUES
('Umum',                   'Ruang 101'),
('Gigi dan Mulut',         'Ruang 102'),
('Anak',                   'Ruang 103'),
('Kandungan dan Kebidanan','Ruang 104'),
('Mata',                   'Ruang 105'),
('THT',                    'Ruang 106'),
('Penyakit Dalam',         'Ruang 201'),
('Kulit dan Kelamin',      'Ruang 202'),
('Saraf',                  'Ruang 203'),
('Gizi',                   'Ruang 204');

-- dokter : 11 baris
INSERT INTO dokter (nama_dokter, jenis_kelamin, no_sip, no_telp, id_poli) VALUES
('dr. Andi Prasetyo',            'L', 'SIP-503/001/2024', '081211110001', 1),
('dr. Siti Rahmawati',           'P', 'SIP-503/002/2024', '081211110002', 1),
('drg. Budi Santoso',            'L', 'SIP-503/003/2024', '081211110003', 2),
('dr. Ratna Dewi, Sp.A',         'P', 'SIP-503/004/2024', '081211110004', 3),
('dr. Maya Kusuma, Sp.OG',       'P', 'SIP-503/005/2024', '081211110005', 4),
('dr. Hendra Wijaya, Sp.M',      'L', 'SIP-503/006/2024', '081211110006', 5),
('dr. Fajar Nugroho, Sp.THT-KL', 'L', 'SIP-503/007/2024', '081211110007', 6),
('dr. Lestari Hapsari, Sp.PD',   'P', 'SIP-503/008/2024', '081211110008', 7),
('dr. Rizky Ramadhan, Sp.KK',    'L', 'SIP-503/009/2024', '081211110009', 8),
('dr. Annisa Putri, Sp.N',       'P', 'SIP-503/010/2024', '081211110010', 9),
('dr. Yoga Pratama, Sp.GK',      'L', 'SIP-503/011/2024', '081211110011', 10);

-- pasien : 15 baris
INSERT INTO pasien (no_rm, nama_pasien, jenis_kelamin, tanggal_lahir, alamat, no_telp, golongan_darah, email) VALUES
('RM-0001','Ahmad Fauzi',    'L','1990-03-12','Jl. Soemantri Brojonegoro No. 12, Gedong Meneng, Bandar Lampung','082177700001','O', 'ahmad.fauzi@example.com'),
('RM-0002','Dewi Lestari',   'P','1995-07-21','Jl. Teuku Umar No. 45, Kedaton, Bandar Lampung',                 '082177700002','A', 'dewi.lestari@example.com'),
('RM-0003','Nadia Putri',    'P','2018-02-14','Jl. Kartini No. 8, Tanjung Karang Pusat, Bandar Lampung',       '082177700003','B', NULL),
('RM-0004','Rina Marlina',   'P','1992-11-05','Jl. Raden Intan No. 21, Enggal, Bandar Lampung',                '082177700004','O', 'rina.marlina@example.com'),
('RM-0005','Bambang Sutrisno','L','1978-09-30','Jl. Ryacudu No. 3, Way Halim, Bandar Lampung',                 '082177700005','AB',NULL),
('RM-0006','Sari Wulandari', 'P','1999-01-17','Jl. Zainal Abidin Pagar Alam No. 77, Rajabasa, Bandar Lampung', '082177700006','A', 'sari.wulandari@example.com'),
('RM-0007','Yoga Aditya',    'L','2001-06-25','Jl. Gatot Subroto No. 19, Tanjung Karang Timur, Bandar Lampung','082177700007','B', NULL),
('RM-0008','Maria Ulfa',     'P','1985-04-08','Jl. Pramuka No. 102, Rajabasa, Bandar Lampung',                 '082177700008','O', 'maria.ulfa@example.com'),
('RM-0009','Hasan Basri',    'L','1969-12-02','Jl. Imam Bonjol No. 56, Kemiling, Bandar Lampung',              '082177700009','A', NULL),
('RM-0010','Lina Agustina',  'P','1988-08-19','Jl. Diponegoro No. 31, Tanjung Karang Pusat, Bandar Lampung',   '082177700010','B', 'lina.agustina@example.com'),
('RM-0011','Joko Santoso',   'L','1965-05-27','Jl. Wolter Monginsidi No. 14, Teluk Betung, Bandar Lampung',    '082177700011','O', NULL),
('RM-0012','Rudi Hartono',   'L','1982-10-10','Jl. Sultan Agung No. 9, Way Halim, Bandar Lampung',             '082177700012','A', 'rudi.hartono@example.com'),
('RM-0013','Kevin Pratama',  'L','2017-09-09','Jl. Hos Cokroaminoto No. 66, Teluk Betung, Bandar Lampung',     '082177700013','O', NULL),
('RM-0014','Dian Permata',   'P','1997-03-03','Jl. Urip Sumoharjo No. 27, Sukarame, Bandar Lampung',           '082177700014','AB','dian.permata@example.com'),
('RM-0015','Slamet Riyadi',  'L','1958-01-15','Jl. Antasari No. 5, Sukabumi, Bandar Lampung',                  '082177700015','B', NULL);

-- obat : 15 baris
INSERT INTO obat (nama_obat, satuan, harga, stok) VALUES
('Paracetamol 500 mg',              'tablet', 500,   500),
('Amoxicillin 500 mg',              'kapsul', 1500,  300),
('Cetirizine 10 mg',                'tablet', 1200,  200),
('Ibuprofen 400 mg',                'tablet', 1000,  250),
('Omeprazole 20 mg',                'kapsul', 2500,  150),
('Antasida DOEN',                   'tablet', 500,   400),
('Vitamin C 500 mg',                'tablet', 800,   600),
('Salbutamol 2 mg',                 'tablet', 700,   120),
('Ambroxol 30 mg',                  'tablet', 600,   300),
('Dexamethasone 0,5 mg',            'tablet', 400,   200),
('Metformin 500 mg',                'tablet', 900,   180),
('Amlodipine 5 mg',                 'tablet', 1100,  160),
('Sirup Paracetamol 60 ml',         'botol',  15000, 40),
('Salep Hidrokortison 2,5%',        'tube',   12000, 22),
('Tetes Mata Chloramphenicol',      'botol',  18000, 12);

-- pendaftaran : 20 baris
INSERT INTO pendaftaran (id_pasien, id_dokter, tanggal_daftar, keluhan, status) VALUES
(1,  1,  '2026-10-05', 'Demam dan batuk sejak 3 hari',                    'Selesai'),
(2,  3,  '2026-10-06', 'Sakit gigi pada geraham kiri bawah',              'Selesai'),
(3,  4,  '2026-10-08', 'Demam dan nafsu makan menurun',                   'Selesai'),
(4,  5,  '2026-10-12', 'Kontrol kehamilan trimester kedua',               'Selesai'),
(5,  8,  '2026-10-14', 'Nyeri ulu hati dan mual',                         'Selesai'),
(6,  9,  '2026-10-19', 'Gatal dan ruam kemerahan pada lengan',            'Selesai'),
(7,  2,  '2026-10-21', 'Pilek dan bersin-bersin',                         'Selesai'),
(8,  10, '2026-10-26', 'Sakit kepala berulang',                           'Selesai'),
(9,  6,  '2026-11-02', 'Mata merah dan berair',                           'Selesai'),
(10, 7,  '2026-11-04', 'Telinga nyeri dan berdenging',                    'Selesai'),
(11, 8,  '2026-11-09', 'Kontrol gula darah',                              'Selesai'),
(12, 1,  '2026-11-11', 'Batuk berdahak lebih dari seminggu',              'Selesai'),
(13, 4,  '2026-11-16', 'Batuk dan pilek',                                 'Selesai'),
(14, 11, '2026-11-23', 'Konsultasi pengaturan menu diet',                 'Selesai'),
(15, 8,  '2026-11-30', 'Kontrol tekanan darah',                           'Selesai'),
(1,  2,  '2026-12-07', 'Nyeri otot dan badan lemas',                      'Diperiksa'),
(5,  8,  '2026-12-08', 'Kontrol keluhan lambung',                         'Diperiksa'),
(3,  4,  '2026-12-10', 'Konsultasi tumbuh kembang anak',                  'Menunggu'),
(9,  1,  '2026-12-11', 'Flu dan sakit tenggorokan',                       'Menunggu'),
(12, 3,  '2026-12-09', 'Gigi berlubang',                                  'Batal');

-- pemeriksaan : 15 baris (untuk pendaftaran nomor 1 sampai 15 yang berstatus Selesai)
INSERT INTO pemeriksaan (id_pendaftaran, diagnosa, tindakan, tekanan_darah, suhu_badan, biaya_pemeriksaan) VALUES
(1,  'Infeksi saluran pernapasan atas (ISPA)', 'Pemeriksaan fisik dan edukasi istirahat',  '120/80', 38.2,  50000),
(2,  'Karies gigi dengan pulpitis',            'Penambalan sementara',                     '118/76', 36.6, 150000),
(3,  'Demam akibat infeksi virus',             'Observasi dan edukasi orang tua',          NULL,     38.5,  60000),
(4,  'Kehamilan 24 minggu normal',             'USG kandungan',                            '110/70', 36.7, 200000),
(5,  'Dispepsia (gastritis)',                  'Edukasi pola makan',                       '125/80', 36.5, 100000),
(6,  'Dermatitis kontak alergi',               'Pemeriksaan kulit',                        '115/75', 36.6, 100000),
(7,  'Rinitis alergi',                         'Pemeriksaan fisik',                        '120/78', 36.8,  50000),
(8,  'Sefalgia tipe tegang',                   'Pemeriksaan neurologis',                   '130/85', 36.7, 120000),
(9,  'Konjungtivitis',                         'Pemeriksaan mata dan pembersihan',         '128/82', 36.6, 100000),
(10, 'Otitis media akut',                      'Pembersihan telinga',                      '118/76', 37.0, 120000),
(11, 'Diabetes melitus tipe 2',                'Pemeriksaan gula darah',                   '135/85', 36.6, 100000),
(12, 'Bronkitis akut',                         'Pemeriksaan paru',                         '120/80', 37.4,  50000),
(13, 'Common cold pada anak',                  'Observasi',                                NULL,     37.8,  60000),
(14, 'Konsultasi gizi seimbang',               'Penyusunan menu diet',                     '110/70', 36.5,  80000),
(15, 'Hipertensi derajat 1',                   'Pengukuran tekanan darah dan edukasi',     '150/95', 36.6, 100000);

-- resep : 26 baris
INSERT INTO resep (id_pemeriksaan, id_obat, jumlah, aturan_pakai) VALUES
(1,  1,  10, '3 x 1 tablet sesudah makan'),
(1,  9,  10, '3 x 1 tablet sesudah makan'),
(1,  7,  10, '1 x 1 tablet pagi hari'),
(2,  1,  10, '3 x 1 tablet bila nyeri'),
(2,  2,  15, '3 x 1 kapsul sesudah makan'),
(3,  13, 1,  '3 x 1 sendok takar'),
(3,  7,  10, '1 x 1/2 tablet'),
(4,  7,  30, '1 x 1 tablet pagi hari'),
(5,  5,  14, '1 x 1 kapsul sebelum makan'),
(5,  6,  20, '3 x 1 tablet sebelum makan'),
(6,  14, 2,  '2 x sehari oleskan tipis'),
(6,  3,  10, '1 x 1 tablet malam hari'),
(7,  3,  10, '1 x 1 tablet malam hari'),
(7,  1,  6,  '3 x 1 tablet bila demam'),
(8,  4,  10, '3 x 1 tablet sesudah makan'),
(8,  7,  10, '1 x 1 tablet pagi hari'),
(9,  15, 1,  '4 x 1 tetes pada mata'),
(10, 2,  15, '3 x 1 kapsul sesudah makan'),
(10, 4,  10, '3 x 1 tablet sesudah makan'),
(11, 11, 60, '2 x 1 tablet sesudah makan'),
(12, 9,  15, '3 x 1 tablet sesudah makan'),
(12, 1,  10, '3 x 1 tablet bila demam'),
(12, 7,  10, '1 x 1 tablet pagi hari'),
(13, 13, 1,  '3 x 1 sendok takar'),
(14, 7,  30, '1 x 1 tablet pagi hari'),
(15, 12, 30, '1 x 1 tablet pagi hari');
