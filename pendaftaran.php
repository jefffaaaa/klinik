<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';
$daftar_status = ['Menunggu', 'Diperiksa', 'Selesai', 'Batal'];

/* ===================== PROSES (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_pendaftaran'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM pendaftaran WHERE id_pendaftaran = ?")->execute([$id]);
            setFlash('success', 'Data pendaftaran berhasil dihapus.');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23503'
                ? 'Pendaftaran tidak dapat dihapus karena sudah memiliki hasil pemeriksaan.' : pesanError($ex));
        }
        redirect('pendaftaran.php');
    }

    if ($aksi === 'simpan') {
        $pasien = (int)$_POST['id_pasien']; $dokter = (int)$_POST['id_dokter'];
        $tanggal = $_POST['tanggal_daftar']; $keluhan = trim($_POST['keluhan']);
        $status = in_array($_POST['status'] ?? '', $daftar_status) ? $_POST['status'] : 'Menunggu';
        if (!$pasien || !$dokter || $tanggal === '' || $keluhan === '') {
            setFlash('danger', 'Pasien, dokter, tanggal, dan keluhan wajib diisi.');
            redirect($id ? "pendaftaran.php?aksi=ubah&id=$id" : 'pendaftaran.php?aksi=tambah');
        }
        try {
            if ($id) {
                $pdo->prepare("UPDATE pendaftaran SET id_pasien=?, id_dokter=?, tanggal_daftar=?, keluhan=?, status=?
                               WHERE id_pendaftaran=?")->execute([$pasien, $dokter, $tanggal, $keluhan, $status, $id]);
                setFlash('success', 'Data pendaftaran berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO pendaftaran (id_pasien, id_dokter, tanggal_daftar, keluhan, status)
                               VALUES (?,?,?,?,'Menunggu')")->execute([$pasien, $dokter, $tanggal, $keluhan]);
                setFlash('success', 'Pendaftaran berhasil. Pasien masuk antrean.');
            }
            redirect('pendaftaran.php');
        } catch (PDOException $ex) {
            setFlash('danger', pesanError($ex));
            redirect($id ? "pendaftaran.php?aksi=ubah&id=$id" : 'pendaftaran.php?aksi=tambah');
        }
    }
}

$judul = 'Pendaftaran'; $menu = 'pendaftaran';

/* ===================== FORM TAMBAH / UBAH ===================== */
if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_pendaftaran'=>'', 'id_pasien'=>'', 'id_dokter'=>'', 'tanggal_daftar'=>date('Y-m-d'), 'keluhan'=>'', 'status'=>'Menunggu'];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM pendaftaran WHERE id_pendaftaran = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('pendaftaran.php'); }
    }
    $pasien_opsi = $pdo->query("SELECT id_pasien, no_rm, nama_pasien FROM pasien ORDER BY nama_pasien")->fetchAll();
    $dokter_opsi = $pdo->query("SELECT dk.id_dokter, dk.nama_dokter, pl.nama_poli
                                FROM dokter dk JOIN poli pl ON pl.id_poli = dk.id_poli
                                ORDER BY pl.nama_poli, dk.nama_dokter")->fetchAll();
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Pendaftaran pasien' : 'Ubah pendaftaran' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="pendaftaran.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_pendaftaran" value="<?= e($p['id_pendaftaran']) ?>">
        <div class="col-md-6"><label class="form-label">Pasien</label>
            <select class="form-select" name="id_pasien" required>
                <option value="">Pilih pasien</option>
                <?php foreach ($pasien_opsi as $o): ?>
                    <option value="<?= (int)$o['id_pasien'] ?>" <?= (int)$p['id_pasien']===(int)$o['id_pasien']?'selected':'' ?>>
                        <?= e($o['nama_pasien']) ?> (<?= e($o['no_rm']) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label">Dokter dan poli</label>
            <select class="form-select" name="id_dokter" required>
                <option value="">Pilih dokter</option>
                <?php foreach ($dokter_opsi as $o): ?>
                    <option value="<?= (int)$o['id_dokter'] ?>" <?= (int)$p['id_dokter']===(int)$o['id_dokter']?'selected':'' ?>>
                        <?= e($o['nama_dokter']) ?> &ndash; <?= e($o['nama_poli']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="form-label">Tanggal kunjungan</label>
            <input type="date" class="form-control" name="tanggal_daftar" value="<?= e($p['tanggal_daftar']) ?>" required></div>
        <?php if ($aksi === 'ubah'): ?>
        <div class="col-md-3"><label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach ($daftar_status as $s): ?>
                    <option <?= $p['status']===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="col-12"><label class="form-label">Keluhan</label>
            <textarea class="form-control" name="keluhan" rows="2" required><?= e($p['keluhan']) ?></textarea></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan data</button>
            <a class="btn btn-outline-secondary" href="pendaftaran.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

/* ===================== DAFTAR + FILTER ===================== */
$q = trim($_GET['q'] ?? '');
$f_status = $_GET['status'] ?? '';
$f_poli = (int)($_GET['poli'] ?? 0);
$where = []; $param = [];
if ($q !== '')        { $where[] = "(ps.nama_pasien ILIKE ? OR ps.no_rm ILIKE ? OR pd.keluhan ILIKE ?)"; array_push($param, "%$q%", "%$q%", "%$q%"); }
if ($f_status !== '') { $where[] = "pd.status = ?"; $param[] = $f_status; }
if ($f_poli > 0)      { $where[] = "pl.id_poli = ?"; $param[] = $f_poli; }
$sql = "SELECT pd.*, ps.nama_pasien, ps.no_rm, dk.nama_dokter, pl.nama_poli,
               pm.id_pemeriksaan
        FROM pendaftaran pd
        JOIN pasien ps ON ps.id_pasien = pd.id_pasien
        JOIN dokter dk ON dk.id_dokter = pd.id_dokter
        JOIN poli   pl ON pl.id_poli   = dk.id_poli
        LEFT JOIN pemeriksaan pm ON pm.id_pendaftaran = pd.id_pendaftaran"
     . ($where ? " WHERE " . implode(' AND ', $where) : "")
     . " ORDER BY pd.tanggal_daftar DESC, pd.id_pendaftaran DESC";
$st = $pdo->prepare($sql);
$st->execute($param);
$data = $st->fetchAll();
$poli_opsi = $pdo->query("SELECT id_poli, nama_poli FROM poli ORDER BY nama_poli")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Pendaftaran</h1><p><?= count($data) ?> pendaftaran ditemukan</p></div>
    <a class="btn btn-primary" href="pendaftaran.php?aksi=tambah">Daftarkan pasien</a>
</div>
<section class="panel">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari pasien, No. RM, atau keluhan"></div>
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">Semua status</option>
                <?php foreach ($daftar_status as $s): ?>
                    <option <?= $f_status===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-3">
            <select class="form-select" name="poli">
                <option value="0">Semua poli</option>
                <?php foreach ($poli_opsi as $o): ?>
                    <option value="<?= (int)$o['id_poli'] ?>" <?= $f_poli===(int)$o['id_poli']?'selected':'' ?>><?= e($o['nama_poli']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-secondary" href="pendaftaran.php">Reset</a>
        </div>
    </form>
    <div class="tabel-bungkus">
    <table class="table table-hover tabel">
        <thead><tr><th>Tanggal</th><th>Pasien</th><th>Poli / dokter</th><th>Keluhan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$data): ?><tr><td colspan="6" class="kosong">Data pendaftaran tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($data as $r): ?>
            <tr>
                <td><?= tgl($r['tanggal_daftar']) ?></td>
                <td><strong><?= e($r['nama_pasien']) ?></strong><br><small class="text-secondary"><?= e($r['no_rm']) ?></small></td>
                <td><?= e($r['nama_poli']) ?><br><small class="text-secondary"><?= e($r['nama_dokter']) ?></small></td>
                <td><?= e($r['keluhan']) ?></td>
                <td><?= badgeStatus($r['status']) ?></td>
                <td class="text-nowrap">
                    <?php if ($r['id_pemeriksaan']): ?>
                        <a class="btn btn-sm btn-outline-primary" href="pemeriksaan.php?aksi=detail&amp;id=<?= (int)$r['id_pemeriksaan'] ?>">Hasil</a>
                    <?php elseif ($r['status'] !== 'Batal'): ?>
                        <a class="btn btn-sm btn-primary" href="pemeriksaan.php?aksi=tambah&amp;daftar=<?= (int)$r['id_pendaftaran'] ?>">Periksa</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-primary" href="pendaftaran.php?aksi=ubah&amp;id=<?= (int)$r['id_pendaftaran'] ?>">Ubah</a>
                    <form method="post" action="pendaftaran.php?aksi=hapus" class="d-inline"
                          onsubmit="return confirm('Hapus pendaftaran ini?')">
                        <input type="hidden" name="id_pendaftaran" value="<?= (int)$r['id_pendaftaran'] ?>">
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
