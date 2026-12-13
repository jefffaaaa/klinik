<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

/* ---- Filter periode (opsional) ---- */
$dari   = $_GET['dari']   ?? '';
$sampai = $_GET['sampai'] ?? '';
$syarat = ["pd.status <> 'Batal'"]; $param = [];
if ($dari !== '')   { $syarat[] = "pd.tanggal_daftar >= ?"; $param[] = $dari; }
if ($sampai !== '') { $syarat[] = "pd.tanggal_daftar <= ?"; $param[] = $sampai; }
$WHERE = implode(' AND ', $syarat);

function ambil(PDO $pdo, $sql, $param = []) {
    $st = $pdo->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

/* 1. Ringkasan : COUNT, SUM, AVG, MIN, MAX */
$ringkas = ambil($pdo, "
    SELECT COUNT(*)                          AS jumlah,
           COALESCE(SUM(pm.biaya_pemeriksaan), 0)  AS total_jasa,
           COALESCE(ROUND(AVG(pm.biaya_pemeriksaan)), 0) AS rata_rata,
           COALESCE(MIN(pm.biaya_pemeriksaan), 0)  AS terendah,
           COALESCE(MAX(pm.biaya_pemeriksaan), 0)  AS tertinggi
    FROM pemeriksaan pm
    JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
    WHERE $WHERE", $param)[0];

$total_obat = ambil($pdo, "
    SELECT COALESCE(SUM(rs.jumlah * ob.harga), 0) AS total
    FROM resep rs
    JOIN obat ob        ON ob.id_obat = rs.id_obat
    JOIN pemeriksaan pm ON pm.id_pemeriksaan = rs.id_pemeriksaan
    JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
    WHERE $WHERE", $param)[0]['total'];

/* 2. Kunjungan per poli : JOIN + GROUP BY + COUNT */
$per_poli = ambil($pdo, "
    SELECT pl.nama_poli, COUNT(pd.id_pendaftaran) AS jumlah
    FROM pendaftaran pd
    JOIN dokter dk ON dk.id_dokter = pd.id_dokter
    JOIN poli   pl ON pl.id_poli   = dk.id_poli
    WHERE $WHERE
    GROUP BY pl.nama_poli
    ORDER BY jumlah DESC, pl.nama_poli", $param);

/* 3. Kunjungan dan pendapatan jasa per dokter */
$per_dokter = ambil($pdo, "
    SELECT dk.nama_dokter, pl.nama_poli,
           COUNT(pd.id_pendaftaran) AS jumlah,
           COALESCE(SUM(pm.biaya_pemeriksaan), 0) AS jasa
    FROM pendaftaran pd
    JOIN dokter dk ON dk.id_dokter = pd.id_dokter
    JOIN poli   pl ON pl.id_poli   = dk.id_poli
    LEFT JOIN pemeriksaan pm ON pm.id_pendaftaran = pd.id_pendaftaran
    WHERE $WHERE
    GROUP BY dk.nama_dokter, pl.nama_poli
    ORDER BY jumlah DESC, dk.nama_dokter", $param);

/* 4. Obat paling banyak diresepkan : SUM + ORDER BY + LIMIT */
$obat_laris = ambil($pdo, "
    SELECT ob.nama_obat, ob.satuan, SUM(rs.jumlah) AS total, COUNT(*) AS kali
    FROM resep rs
    JOIN obat ob        ON ob.id_obat = rs.id_obat
    JOIN pemeriksaan pm ON pm.id_pemeriksaan = rs.id_pemeriksaan
    JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
    WHERE $WHERE
    GROUP BY ob.nama_obat, ob.satuan
    ORDER BY total DESC, ob.nama_obat
    LIMIT 5", $param);

/* 5. Pendapatan jasa per bulan */
$per_bulan = ambil($pdo, "
    SELECT TO_CHAR(pd.tanggal_daftar, 'YYYY-MM') AS bulan,
           COUNT(*) AS jumlah, SUM(pm.biaya_pemeriksaan) AS jasa
    FROM pemeriksaan pm
    JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
    WHERE $WHERE
    GROUP BY TO_CHAR(pd.tanggal_daftar, 'YYYY-MM')
    ORDER BY bulan", $param);

/* 6. Stok obat menipis (tidak dipengaruhi periode) */
$stok_tipis = ambil($pdo, "SELECT nama_obat, satuan, stok FROM obat WHERE stok < 30 ORDER BY stok, nama_obat");

/* 7. Riwayat kunjungan satu pasien */
$id_pasien = (int)($_GET['pasien'] ?? 0);
$daftar_pasien = $pdo->query("SELECT id_pasien, no_rm, nama_pasien FROM pasien ORDER BY nama_pasien")->fetchAll();
$riwayat = [];
if ($id_pasien) {
    $riwayat = ambil($pdo, "
        SELECT pd.tanggal_daftar, pl.nama_poli, dk.nama_dokter, pd.keluhan, pm.diagnosa, pd.status
        FROM pendaftaran pd
        JOIN dokter dk ON dk.id_dokter = pd.id_dokter
        JOIN poli   pl ON pl.id_poli   = dk.id_poli
        LEFT JOIN pemeriksaan pm ON pm.id_pendaftaran = pd.id_pendaftaran
        WHERE pd.id_pasien = ?
        ORDER BY pd.tanggal_daftar DESC", [$id_pasien]);
}

$judul = 'Laporan'; $menu = 'laporan';
require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div>
        <h1>Laporan dan rekapitulasi</h1>
        <p>Periode: <?= $dari ? tgl($dari) : 'awal data' ?> s.d. <?= $sampai ? tgl($sampai) : 'akhir data' ?></p>
    </div>
    <button class="btn btn-outline-primary tidak-dicetak" onclick="window.print()">Cetak laporan</button>
</div>

<section class="panel tidak-dicetak">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-3"><label class="form-label">Dari tanggal</label>
            <input type="date" class="form-control" name="dari" value="<?= e($dari) ?>"></div>
        <div class="col-md-3"><label class="form-label">Sampai tanggal</label>
            <input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>"></div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="laporan.php">Reset</a>
        </div>
    </form>
</section>

<div class="ringkas mt-3">
    <div class="sorot"><b><?= rupiah($ringkas['total_jasa'] + $total_obat) ?></b><span>Total pendapatan</span></div>
    <div><b><?= (int)$ringkas['jumlah'] ?></b><span>Pemeriksaan selesai</span></div>
    <div><b><?= rupiah($ringkas['total_jasa']) ?></b><span>Jasa pemeriksaan</span></div>
    <div><b><?= rupiah($total_obat) ?></b><span>Penjualan obat</span></div>
    <div><b><?= rupiah($ringkas['rata_rata']) ?></b><span>Rata-rata biaya (min <?= rupiah($ringkas['terendah']) ?>, maks <?= rupiah($ringkas['tertinggi']) ?>)</span></div>
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <section class="panel h-100">
            <h2>Jumlah kunjungan per poli</h2>
            <div class="tabel-bungkus"><table class="table tabel">
                <thead><tr><th>Poli</th><th class="text-end">Kunjungan</th></tr></thead>
                <tbody>
                <?php if (!$per_poli): ?><tr><td colspan="2" class="kosong">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
                <?php foreach ($per_poli as $r): ?>
                    <tr><td><?= e($r['nama_poli']) ?></td><td class="angka"><?= (int)$r['jumlah'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel h-100">
            <h2>Pendapatan jasa per bulan</h2>
            <div class="tabel-bungkus"><table class="table tabel">
                <thead><tr><th>Bulan</th><th class="text-end">Pemeriksaan</th><th class="text-end">Jasa</th></tr></thead>
                <tbody>
                <?php if (!$per_bulan): ?><tr><td colspan="3" class="kosong">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
                <?php foreach ($per_bulan as $r): ?>
                    <tr><td><?= e($r['bulan']) ?></td><td class="angka"><?= (int)$r['jumlah'] ?></td><td class="angka"><?= rupiah($r['jasa']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
</div>

<section class="panel">
    <h2>Kunjungan dan jasa per dokter</h2>
    <div class="tabel-bungkus"><table class="table tabel">
        <thead><tr><th>Dokter</th><th>Poli</th><th class="text-end">Kunjungan</th><th class="text-end">Jasa pemeriksaan</th></tr></thead>
        <tbody>
        <?php if (!$per_dokter): ?><tr><td colspan="4" class="kosong">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
        <?php foreach ($per_dokter as $r): ?>
            <tr><td><?= e($r['nama_dokter']) ?></td><td><?= e($r['nama_poli']) ?></td>
                <td class="angka"><?= (int)$r['jumlah'] ?></td><td class="angka"><?= rupiah($r['jasa']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<div class="row g-3 mt-0">
    <div class="col-xl-6">
        <section class="panel h-100">
            <h2>Lima obat paling banyak diresepkan</h2>
            <div class="tabel-bungkus"><table class="table tabel">
                <thead><tr><th>Obat</th><th class="text-end">Diresepkan</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                <?php if (!$obat_laris): ?><tr><td colspan="3" class="kosong">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
                <?php foreach ($obat_laris as $r): ?>
                    <tr><td><?= e($r['nama_obat']) ?></td><td class="angka"><?= (int)$r['kali'] ?> kali</td>
                        <td class="angka"><?= (int)$r['total'] ?> <?= e($r['satuan']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel h-100">
            <h2>Stok obat menipis (kurang dari 30)</h2>
            <div class="tabel-bungkus"><table class="table tabel">
                <thead><tr><th>Obat</th><th class="text-end">Stok</th></tr></thead>
                <tbody>
                <?php if (!$stok_tipis): ?><tr><td colspan="2" class="kosong">Semua stok obat aman.</td></tr><?php endif; ?>
                <?php foreach ($stok_tipis as $r): ?>
                    <tr><td><?= e($r['nama_obat']) ?></td><td class="angka stok-tipis"><?= (int)$r['stok'] ?> <?= e($r['satuan']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
</div>

<section class="panel">
    <h2>Riwayat kunjungan pasien</h2>
    <form class="row g-2 mb-3 tidak-dicetak" method="get">
        <input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="sampai" value="<?= e($sampai) ?>">
        <div class="col-md-6">
            <select class="form-select" name="pasien">
                <option value="0">Pilih pasien</option>
                <?php foreach ($daftar_pasien as $o): ?>
                    <option value="<?= (int)$o['id_pasien'] ?>" <?= $id_pasien===(int)$o['id_pasien']?'selected':'' ?>><?= e($o['nama_pasien']) ?> (<?= e($o['no_rm']) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><button class="btn btn-primary">Tampilkan</button></div>
    </form>
    <?php if ($id_pasien): ?>
    <div class="tabel-bungkus"><table class="table tabel">
        <thead><tr><th>Tanggal</th><th>Poli</th><th>Dokter</th><th>Keluhan</th><th>Diagnosa</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$riwayat): ?><tr><td colspan="6" class="kosong">Pasien ini belum pernah berkunjung.</td></tr><?php endif; ?>
        <?php foreach ($riwayat as $r): ?>
            <tr><td><?= tgl($r['tanggal_daftar']) ?></td><td><?= e($r['nama_poli']) ?></td><td><?= e($r['nama_dokter']) ?></td>
                <td><?= e($r['keluhan']) ?></td><td><?= e($r['diagnosa'] ?: '-') ?></td><td><?= badgeStatus($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
        <div class="kosong tidak-dicetak">Pilih pasien untuk melihat riwayat kunjungannya.</div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
