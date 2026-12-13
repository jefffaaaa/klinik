<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';

/* ===================== PROSES (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- Simpan pemeriksaan (tambah / ubah) ----
    if ($aksi === 'simpan') {
        $id = (int)($_POST['id_pemeriksaan'] ?? 0);
        $daftar = (int)$_POST['id_pendaftaran'];
        $diagnosa = trim($_POST['diagnosa']); $tindakan = trim($_POST['tindakan']) ?: null;
        $td = trim($_POST['tekanan_darah']) ?: null;
        $suhu = $_POST['suhu_badan'] !== '' ? $_POST['suhu_badan'] : null;
        $biaya = $_POST['biaya_pemeriksaan'] !== '' ? $_POST['biaya_pemeriksaan'] : 0;
        if (!$daftar || $diagnosa === '') {
            setFlash('danger', 'Pendaftaran dan diagnosa wajib diisi.');
            redirect($id ? "pemeriksaan.php?aksi=ubah&id=$id" : 'pemeriksaan.php?aksi=tambah');
        }
        try {
            if ($id) {
                $pdo->prepare("UPDATE pemeriksaan SET diagnosa=?, tindakan=?, tekanan_darah=?, suhu_badan=?, biaya_pemeriksaan=?
                               WHERE id_pemeriksaan=?")->execute([$diagnosa, $tindakan, $td, $suhu, $biaya, $id]);
                setFlash('success', 'Hasil pemeriksaan berhasil diperbarui.');
                redirect("pemeriksaan.php?aksi=detail&id=$id");
            }
            // Tambah: simpan pemeriksaan DAN ubah status pendaftaran menjadi Selesai dalam satu transaksi
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pemeriksaan (id_pendaftaran, diagnosa, tindakan, tekanan_darah, suhu_badan, biaya_pemeriksaan)
                           VALUES (?,?,?,?,?,?)")->execute([$daftar, $diagnosa, $tindakan, $td, $suhu, $biaya]);
            $baru = $pdo->lastInsertId('pemeriksaan_id_pemeriksaan_seq');
            $pdo->prepare("UPDATE pendaftaran SET status = 'Selesai' WHERE id_pendaftaran = ?")->execute([$daftar]);
            $pdo->commit();
            setFlash('success', 'Pemeriksaan tersimpan. Tambahkan resep obat jika diperlukan.');
            redirect("pemeriksaan.php?aksi=detail&id=$baru");
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', $ex->getCode() === '23505' ? 'Pendaftaran ini sudah memiliki hasil pemeriksaan.' : pesanError($ex));
            redirect($id ? "pemeriksaan.php?aksi=ubah&id=$id" : 'pemeriksaan.php?aksi=tambah');
        }
    }

    // ---- Hapus pemeriksaan: kembalikan stok obat, resep ikut terhapus (ON DELETE CASCADE) ----
    if ($aksi === 'hapus') {
        $id = (int)$_POST['id_pemeriksaan'];
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE obat o SET stok = o.stok + r.jumlah
                           FROM resep r WHERE r.id_obat = o.id_obat AND r.id_pemeriksaan = ?")->execute([$id]);
            $pdo->prepare("UPDATE pendaftaran SET status = 'Menunggu'
                           WHERE id_pendaftaran = (SELECT id_pendaftaran FROM pemeriksaan WHERE id_pemeriksaan = ?)")->execute([$id]);
            $pdo->prepare("DELETE FROM pemeriksaan WHERE id_pemeriksaan = ?")->execute([$id]);
            $pdo->commit();
            setFlash('success', 'Data pemeriksaan dihapus. Stok obat dikembalikan dan pendaftaran kembali menunggu.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', pesanError($ex));
        }
        redirect('pemeriksaan.php');
    }

    // ---- Tambah resep: kurangi stok obat ----
    if ($aksi === 'resep_tambah') {
        $id = (int)$_POST['id_pemeriksaan']; $obat = (int)$_POST['id_obat'];
        $jumlah = (int)$_POST['jumlah']; $aturan = trim($_POST['aturan_pakai']);
        if (!$obat || $jumlah < 1 || $aturan === '') {
            setFlash('danger', 'Obat, jumlah (minimal 1), dan aturan pakai wajib diisi.');
            redirect("pemeriksaan.php?aksi=detail&id=$id");
        }
        try {
            $pdo->beginTransaction();
            $kurang = $pdo->prepare("UPDATE obat SET stok = stok - ? WHERE id_obat = ? AND stok >= ?");
            $kurang->execute([$jumlah, $obat, $jumlah]);
            if ($kurang->rowCount() === 0) {
                $pdo->rollBack();
                setFlash('danger', 'Stok obat tidak mencukupi.');
                redirect("pemeriksaan.php?aksi=detail&id=$id");
            }
            $pdo->prepare("INSERT INTO resep (id_pemeriksaan, id_obat, jumlah, aturan_pakai) VALUES (?,?,?,?)")
                ->execute([$id, $obat, $jumlah, $aturan]);
            $pdo->commit();
            setFlash('success', 'Obat ditambahkan ke resep dan stok berkurang.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', $ex->getCode() === '23505' ? 'Obat tersebut sudah ada di resep ini.' : pesanError($ex));
        }
        redirect("pemeriksaan.php?aksi=detail&id=$id");
    }

    // ---- Hapus resep: kembalikan stok obat ----
    if ($aksi === 'resep_hapus') {
        $id = (int)$_POST['id_pemeriksaan']; $resep = (int)$_POST['id_resep'];
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE obat o SET stok = o.stok + r.jumlah
                           FROM resep r WHERE r.id_obat = o.id_obat AND r.id_resep = ?")->execute([$resep]);
            $pdo->prepare("DELETE FROM resep WHERE id_resep = ?")->execute([$resep]);
            $pdo->commit();
            setFlash('success', 'Obat dihapus dari resep dan stok dikembalikan.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', pesanError($ex));
        }
        redirect("pemeriksaan.php?aksi=detail&id=$id");
    }
}

$judul = 'Pemeriksaan'; $menu = 'pemeriksaan';

/* ===================== FORM TAMBAH / UBAH ===================== */
if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_pemeriksaan'=>'', 'id_pendaftaran'=>(int)($_GET['daftar'] ?? 0), 'diagnosa'=>'', 'tindakan'=>'',
          'tekanan_darah'=>'', 'suhu_badan'=>'', 'biaya_pemeriksaan'=>''];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM pemeriksaan WHERE id_pemeriksaan = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data pemeriksaan tidak ditemukan.'); redirect('pemeriksaan.php'); }
    }
    // Pendaftaran yang boleh diperiksa: belum Batal dan belum punya hasil pemeriksaan
    $opsi = $pdo->prepare("
        SELECT pd.id_pendaftaran, pd.tanggal_daftar, pd.keluhan, ps.nama_pasien, dk.nama_dokter
        FROM pendaftaran pd
        JOIN pasien ps ON ps.id_pasien = pd.id_pasien
        JOIN dokter dk ON dk.id_dokter = pd.id_dokter
        WHERE pd.id_pendaftaran = :sendiri
           OR (pd.status IN ('Menunggu','Diperiksa')
               AND NOT EXISTS (SELECT 1 FROM pemeriksaan pm WHERE pm.id_pendaftaran = pd.id_pendaftaran))
        ORDER BY pd.tanggal_daftar, pd.id_pendaftaran");
    $opsi->execute(['sendiri' => (int)$p['id_pendaftaran']]);
    $opsi = $opsi->fetchAll();
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Input hasil pemeriksaan' : 'Ubah hasil pemeriksaan' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="pemeriksaan.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_pemeriksaan" value="<?= e($p['id_pemeriksaan']) ?>">
        <div class="col-12"><label class="form-label">Pendaftaran pasien</label>
            <select class="form-select" name="id_pendaftaran" required <?= $aksi === 'ubah' ? 'disabled' : '' ?>>
                <option value="">Pilih pendaftaran</option>
                <?php foreach ($opsi as $o): ?>
                    <option value="<?= (int)$o['id_pendaftaran'] ?>" <?= (int)$p['id_pendaftaran']===(int)$o['id_pendaftaran']?'selected':'' ?>>
                        <?= tgl($o['tanggal_daftar']) ?> &ndash; <?= e($o['nama_pasien']) ?> (<?= e($o['nama_dokter']) ?>) &ndash; <?= e($o['keluhan']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($aksi === 'ubah'): ?><input type="hidden" name="id_pendaftaran" value="<?= (int)$p['id_pendaftaran'] ?>"><?php endif; ?>
        </div>
        <div class="col-md-6"><label class="form-label">Diagnosa</label>
            <input class="form-control" name="diagnosa" value="<?= e($p['diagnosa']) ?>" required maxlength="200"></div>
        <div class="col-md-6"><label class="form-label">Tindakan</label>
            <input class="form-control" name="tindakan" value="<?= e($p['tindakan']) ?>" maxlength="200"></div>
        <div class="col-md-3"><label class="form-label">Tekanan darah</label>
            <input class="form-control" name="tekanan_darah" value="<?= e($p['tekanan_darah']) ?>" placeholder="120/80" maxlength="10"></div>
        <div class="col-md-3"><label class="form-label">Suhu badan (&deg;C)</label>
            <input type="number" step="0.1" min="30" max="45" class="form-control" name="suhu_badan" value="<?= e($p['suhu_badan']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Biaya pemeriksaan (Rp)</label>
            <input type="number" min="0" step="1000" class="form-control" name="biaya_pemeriksaan"
                   value="<?= e($p['biaya_pemeriksaan'] === '' ? '' : (int)$p['biaya_pemeriksaan']) ?>" required></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan pemeriksaan</button>
            <a class="btn btn-outline-secondary" href="pemeriksaan.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

/* ===================== DETAIL PEMERIKSAAN + RESEP ===================== */
if ($aksi === 'detail') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare("
        SELECT pm.*, pd.tanggal_daftar, pd.keluhan, ps.nama_pasien, ps.no_rm, ps.tanggal_lahir,
               dk.nama_dokter, pl.nama_poli
        FROM pemeriksaan pm
        JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
        JOIN pasien ps ON ps.id_pasien = pd.id_pasien
        JOIN dokter dk ON dk.id_dokter = pd.id_dokter
        JOIN poli   pl ON pl.id_poli   = dk.id_poli
        WHERE pm.id_pemeriksaan = ?");
    $st->execute([$id]);
    $m = $st->fetch();
    if (!$m) { setFlash('danger', 'Data pemeriksaan tidak ditemukan.'); redirect('pemeriksaan.php'); }

    $st = $pdo->prepare("
        SELECT rs.*, ob.nama_obat, ob.satuan, ob.harga, rs.jumlah * ob.harga AS subtotal
        FROM resep rs JOIN obat ob ON ob.id_obat = rs.id_obat
        WHERE rs.id_pemeriksaan = ? ORDER BY rs.id_resep");
    $st->execute([$id]);
    $resep = $st->fetchAll();
    $total_obat = array_sum(array_column($resep, 'subtotal'));
    $obat_opsi = $pdo->query("SELECT id_obat, nama_obat, satuan, stok FROM obat WHERE stok > 0 ORDER BY nama_obat")->fetchAll();

    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman">
        <div><h1>Hasil pemeriksaan</h1><p><?= e($m['nama_pasien']) ?> &ndash; <?= tgl($m['tanggal_daftar']) ?></p></div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="pemeriksaan.php">Kembali</a>
            <a class="btn btn-outline-primary" href="pemeriksaan.php?aksi=ubah&amp;id=<?= $id ?>">Ubah</a>
        </div>
    </div>

    <section class="panel">
        <div class="row g-3">
            <div class="col-md-4"><small class="text-secondary">Pasien</small><br><strong><?= e($m['nama_pasien']) ?></strong>
                (<?= e($m['no_rm']) ?>, <?= umur($m['tanggal_lahir']) ?> th)</div>
            <div class="col-md-4"><small class="text-secondary">Dokter</small><br><strong><?= e($m['nama_dokter']) ?></strong>, poli <?= e($m['nama_poli']) ?></div>
            <div class="col-md-4"><small class="text-secondary">Keluhan</small><br><?= e($m['keluhan']) ?></div>
            <div class="col-md-4"><small class="text-secondary">Diagnosa</small><br><strong><?= e($m['diagnosa']) ?></strong></div>
            <div class="col-md-4"><small class="text-secondary">Tindakan</small><br><?= e($m['tindakan'] ?: '-') ?></div>
            <div class="col-md-2"><small class="text-secondary">Tekanan darah</small><br><?= e($m['tekanan_darah'] ?: '-') ?></div>
            <div class="col-md-2"><small class="text-secondary">Suhu badan</small><br><?= $m['suhu_badan'] !== null ? e($m['suhu_badan']) . ' &deg;C' : '-' ?></div>
        </div>
    </section>

    <section class="panel">
        <h2>Resep obat</h2>
        <div class="tabel-bungkus mb-3">
        <table class="table tabel">
            <thead><tr><th>Obat</th><th>Aturan pakai</th><th class="text-end">Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th><th></th></tr></thead>
            <tbody>
            <?php if (!$resep): ?><tr><td colspan="6" class="kosong">Belum ada obat pada resep ini.</td></tr><?php endif; ?>
            <?php foreach ($resep as $r): ?>
                <tr>
                    <td><strong><?= e($r['nama_obat']) ?></strong></td>
                    <td><?= e($r['aturan_pakai']) ?></td>
                    <td class="angka"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                    <td class="angka"><?= rupiah($r['harga']) ?></td>
                    <td class="angka"><?= rupiah($r['subtotal']) ?></td>
                    <td>
                        <form method="post" action="pemeriksaan.php?aksi=resep_hapus" onsubmit="return confirm('Hapus obat dari resep?')">
                            <input type="hidden" name="id_pemeriksaan" value="<?= $id ?>">
                            <input type="hidden" name="id_resep" value="<?= (int)$r['id_resep'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="text-end">Biaya pemeriksaan</td><td class="angka"><?= rupiah($m['biaya_pemeriksaan']) ?></td><td></td></tr>
                <tr><td colspan="4" class="text-end">Total obat</td><td class="angka"><?= rupiah($total_obat) ?></td><td></td></tr>
                <tr><td colspan="4" class="text-end"><strong>Total tagihan</strong></td><td class="angka"><strong><?= rupiah($m['biaya_pemeriksaan'] + $total_obat) ?></strong></td><td></td></tr>
            </tfoot>
        </table>
        </div>

        <form method="post" action="pemeriksaan.php?aksi=resep_tambah" class="row g-2 align-items-end">
            <input type="hidden" name="id_pemeriksaan" value="<?= $id ?>">
            <div class="col-md-4"><label class="form-label">Tambah obat</label>
                <select class="form-select" name="id_obat" required>
                    <option value="">Pilih obat</option>
                    <?php foreach ($obat_opsi as $o): ?>
                        <option value="<?= (int)$o['id_obat'] ?>"><?= e($o['nama_obat']) ?> (stok <?= (int)$o['stok'] ?> <?= e($o['satuan']) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-2"><label class="form-label">Jumlah</label>
                <input type="number" min="1" class="form-control" name="jumlah" required></div>
            <div class="col-md-4"><label class="form-label">Aturan pakai</label>
                <input class="form-control" name="aturan_pakai" placeholder="3 x 1 sesudah makan" required maxlength="100"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Tambah ke resep</button></div>
        </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

/* ===================== DAFTAR PEMERIKSAAN ===================== */
$q = trim($_GET['q'] ?? '');
$where = []; $param = [];
if ($q !== '') { $where[] = "(ps.nama_pasien ILIKE ? OR pm.diagnosa ILIKE ? OR dk.nama_dokter ILIKE ?)"; array_push($param, "%$q%", "%$q%", "%$q%"); }
$sql = "SELECT pm.id_pemeriksaan, pm.diagnosa, pm.biaya_pemeriksaan, pd.tanggal_daftar,
               ps.nama_pasien, dk.nama_dokter, pl.nama_poli,
               (SELECT COUNT(*) FROM resep rs WHERE rs.id_pemeriksaan = pm.id_pemeriksaan) AS jumlah_obat
        FROM pemeriksaan pm
        JOIN pendaftaran pd ON pd.id_pendaftaran = pm.id_pendaftaran
        JOIN pasien ps ON ps.id_pasien = pd.id_pasien
        JOIN dokter dk ON dk.id_dokter = pd.id_dokter
        JOIN poli   pl ON pl.id_poli   = dk.id_poli"
     . ($where ? " WHERE " . implode(' AND ', $where) : "")
     . " ORDER BY pd.tanggal_daftar DESC, pm.id_pemeriksaan DESC";
$st = $pdo->prepare($sql);
$st->execute($param);
$data = $st->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Pemeriksaan</h1><p><?= count($data) ?> hasil pemeriksaan</p></div>
    <a class="btn btn-primary" href="pemeriksaan.php?aksi=tambah">Input pemeriksaan</a>
</div>
<section class="panel">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-8"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari pasien, diagnosa, atau dokter"></div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-secondary" href="pemeriksaan.php">Reset</a>
        </div>
    </form>
    <div class="tabel-bungkus">
    <table class="table table-hover tabel">
        <thead><tr><th>Tanggal</th><th>Pasien</th><th>Poli / dokter</th><th>Diagnosa</th><th class="text-end">Obat</th><th class="text-end">Biaya</th><th></th></tr></thead>
        <tbody>
        <?php if (!$data): ?><tr><td colspan="7" class="kosong">Belum ada hasil pemeriksaan yang cocok.</td></tr><?php endif; ?>
        <?php foreach ($data as $r): ?>
            <tr>
                <td><?= tgl($r['tanggal_daftar']) ?></td>
                <td><strong><?= e($r['nama_pasien']) ?></strong></td>
                <td><?= e($r['nama_poli']) ?><br><small class="text-secondary"><?= e($r['nama_dokter']) ?></small></td>
                <td><?= e($r['diagnosa']) ?></td>
                <td class="angka"><?= (int)$r['jumlah_obat'] ?> item</td>
                <td class="angka"><?= rupiah($r['biaya_pemeriksaan']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="pemeriksaan.php?aksi=detail&amp;id=<?= (int)$r['id_pemeriksaan'] ?>">Detail</a>
                    <form method="post" action="pemeriksaan.php?aksi=hapus" class="d-inline"
                          onsubmit="return confirm('Hapus hasil pemeriksaan ini beserta resepnya?')">
                        <input type="hidden" name="id_pemeriksaan" value="<?= (int)$r['id_pemeriksaan'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
