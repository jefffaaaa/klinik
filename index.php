<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

// ---- Angka ringkasan (fungsi agregat COUNT dan SUM) ----
$total_pasien  = $pdo->query("SELECT COUNT(*) FROM pasien")->fetchColumn();
$total_dokter  = $pdo->query("SELECT COUNT(*) FROM dokter")->fetchColumn();
$total_kunj    = $pdo->query("SELECT COUNT(*) FROM pendaftaran WHERE status <> 'Batal'")->fetchColumn();
$total_antrean = $pdo->query("SELECT COUNT(*) FROM pendaftaran WHERE status IN ('Menunggu','Diperiksa')")->fetchColumn();
$total_obat_tipis = $pdo->query("SELECT COUNT(*) FROM obat WHERE stok < 30")->fetchColumn();
$total_pendapatan = $pdo->query("
    SELECT COALESCE(SUM(pm.biaya_pemeriksaan), 0)
         + COALESCE((SELECT SUM(rs.jumlah * ob.harga) FROM resep rs JOIN obat ob ON ob.id_obat = rs.id_obat), 0)
    FROM pemeriksaan pm")->fetchColumn();

// ---- Antrean aktif (JOIN 3 tabel) ----
$antrean = $pdo->query("
    SELECT pd.id_pendaftaran, pd.tanggal_daftar, pd.keluhan, pd.status,
           ps.nama_pasien, ps.no_rm, dk.nama_dokter, pl.nama_poli
    FROM pendaftaran pd
    JOIN pasien ps ON ps.id_pasien = pd.id_pasien
    JOIN dokter dk ON dk.id_dokter = pd.id_dokter
    JOIN poli   pl ON pl.id_poli   = dk.id_poli
    WHERE pd.status IN ('Menunggu','Diperiksa')
    ORDER BY pd.tanggal_daftar, pd.id_pendaftaran")->fetchAll();

// ---- Kunjungan per poli (JOIN + GROUP BY) ----
$per_poli = $pdo->query("
    SELECT pl.nama_poli, COUNT(pd.id_pendaftaran) AS jumlah
    FROM poli pl
    LEFT JOIN dokter dk      ON dk.id_poli = pl.id_poli
    LEFT JOIN pendaftaran pd ON pd.id_dokter = dk.id_dokter AND pd.status <> 'Batal'
    GROUP BY pl.nama_poli
    ORDER BY jumlah DESC, pl.nama_poli")->fetchAll();
$maks = max(1, max(array_column($per_poli, 'jumlah')));

// ---- Obat dengan stok menipis ----
$obat_tipis = $pdo->query("SELECT nama_obat, satuan, stok FROM obat WHERE stok < 30 ORDER BY stok")->fetchAll();

$judul = 'Dashboard';
$menu  = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div>
        <h1>Dashboard</h1>
        <p>Ringkasan layanan Klinik Pratama Sehat</p>
    </div>
    <a class="btn btn-primary" href="pendaftaran.php?aksi=tambah">Daftarkan pasien</a>
</div>

<div class="ringkas">
    <div class="sorot"><b><?= $total_antrean ?></b><span>Antrean aktif</span></div>
    <div><b><?= $total_pasien ?></b><span>Pasien terdaftar</span></div>
    <div><b><?= $total_dokter ?></b><span>Dokter</span></div>
    <div><b><?= $total_kunj ?></b><span>Total kunjungan</span></div>
    <div><b><?= rupiah($total_pendapatan) ?></b><span>Total pendapatan</span></div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <section class="panel h-100">
            <h2>Antrean pasien</h2>
            <?php if (!$antrean): ?>
                <div class="kosong">Tidak ada pasien yang sedang menunggu.</div>
            <?php endif; ?>
            <?php foreach ($antrean as $a): ?>
                <div class="antrean-baris">
                    <div>
                        <strong><?= e($a['nama_pasien']) ?></strong> <?= badgeStatus($a['status']) ?>
                        <small><?= e($a['nama_poli']) ?> &ndash; <?= e($a['nama_dokter']) ?> &ndash; <?= tgl($a['tanggal_daftar']) ?></small>
                        <small>Keluhan: <?= e($a['keluhan']) ?></small>
                    </div>
                    <a class="btn btn-sm btn-outline-primary"
                       href="pemeriksaan.php?aksi=tambah&amp;daftar=<?= (int)$a['id_pendaftaran'] ?>">Periksa</a>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="panel">
            <h2>Kunjungan per poli</h2>
            <?php foreach ($per_poli as $p): ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span><?= e($p['nama_poli']) ?></span><strong><?= (int)$p['jumlah'] ?></strong>
                    </div>
                    <div class="batang"><i style="width: <?= round($p['jumlah'] / $maks * 100) ?>%"></i></div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="panel">
            <h2>Stok obat menipis</h2>
            <?php if (!$obat_tipis): ?>
                <div class="kosong">Semua stok obat aman.</div>
            <?php endif; ?>
            <?php foreach ($obat_tipis as $o): ?>
                <div class="d-flex justify-content-between py-1">
                    <span><?= e($o['nama_obat']) ?></span>
                    <span class="stok-tipis"><?= (int)$o['stok'] ?> <?= e($o['satuan']) ?></span>
                </div>
            <?php endforeach; ?>
            <a class="small d-inline-block mt-2" href="obat.php?stok=tipis">Lihat di daftar obat</a>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
