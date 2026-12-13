<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';

/* ===================== PROSES (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_pasien'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM pasien WHERE id_pasien = ?")->execute([$id]);
            setFlash('success', 'Data pasien berhasil dihapus.');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23503'
                ? 'Pasien tidak dapat dihapus karena sudah memiliki riwayat pendaftaran.'
                : pesanError($ex));
        }
        redirect('pasien.php');
    }

    if ($aksi === 'simpan') {
        $d = [
            trim($_POST['no_rm'] ?? ''), trim($_POST['nama_pasien'] ?? ''), $_POST['jenis_kelamin'] ?? 'L',
            $_POST['tanggal_lahir'] ?? '', trim($_POST['alamat'] ?? ''),
            trim($_POST['no_telp'] ?? '') ?: null, ($_POST['golongan_darah'] ?? '') ?: null,
            trim($_POST['email'] ?? '') ?: null,
        ];
        if ($d[0] === '' || $d[1] === '' || $d[4] === '' || $d[3] === '') {
            setFlash('danger', 'No. RM, nama, tanggal lahir, dan alamat wajib diisi.');
            redirect($id ? "pasien.php?aksi=ubah&id=$id" : 'pasien.php?aksi=tambah');
        }
        try {
            if ($id) {
                $d[] = $id;
                $pdo->prepare("UPDATE pasien SET no_rm=?, nama_pasien=?, jenis_kelamin=?, tanggal_lahir=?,
                               alamat=?, no_telp=?, golongan_darah=?, email=? WHERE id_pasien=?")->execute($d);
                setFlash('success', 'Data pasien berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO pasien (no_rm, nama_pasien, jenis_kelamin, tanggal_lahir,
                               alamat, no_telp, golongan_darah, email) VALUES (?,?,?,?,?,?,?,?)")->execute($d);
                setFlash('success', 'Pasien baru berhasil ditambahkan.');
            }
            redirect('pasien.php');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23505' ? 'No. RM sudah dipakai pasien lain.' : pesanError($ex));
            redirect($id ? "pasien.php?aksi=ubah&id=$id" : 'pasien.php?aksi=tambah');
        }
    }
}

/* ===================== TAMPILAN ===================== */
$judul = 'Pasien';
$menu  = 'pasien';

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_pasien'=>'', 'no_rm'=>'', 'nama_pasien'=>'', 'jenis_kelamin'=>'L', 'tanggal_lahir'=>'',
          'alamat'=>'', 'no_telp'=>'', 'golongan_darah'=>'', 'email'=>''];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM pasien WHERE id_pasien = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data pasien tidak ditemukan.'); redirect('pasien.php'); }
    } else {
        // saran nomor rekam medis berikutnya
        $n = $pdo->query("SELECT COALESCE(MAX(SUBSTRING(no_rm FROM 4)::int), 0) + 1 FROM pasien")->fetchColumn();
        $p['no_rm'] = 'RM-' . str_pad($n, 4, '0', STR_PAD_LEFT);
    }
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Tambah pasien' : 'Ubah data pasien' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="pasien.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_pasien" value="<?= e($p['id_pasien']) ?>">
        <div class="col-md-3"><label class="form-label">No. rekam medis</label>
            <input class="form-control" name="no_rm" value="<?= e($p['no_rm']) ?>" required maxlength="10"></div>
        <div class="col-md-6"><label class="form-label">Nama pasien</label>
            <input class="form-control" name="nama_pasien" value="<?= e($p['nama_pasien']) ?>" required maxlength="100"></div>
        <div class="col-md-3"><label class="form-label">Jenis kelamin</label>
            <select class="form-select" name="jenis_kelamin">
                <option value="L" <?= $p['jenis_kelamin']==='L'?'selected':'' ?>>Laki-laki</option>
                <option value="P" <?= $p['jenis_kelamin']==='P'?'selected':'' ?>>Perempuan</option>
            </select></div>
        <div class="col-md-3"><label class="form-label">Tanggal lahir</label>
            <input type="date" class="form-control" name="tanggal_lahir" value="<?= e($p['tanggal_lahir']) ?>" required></div>
        <div class="col-md-3"><label class="form-label">Golongan darah</label>
            <select class="form-select" name="golongan_darah">
                <option value="">Tidak diketahui</option>
                <?php foreach (['A','B','AB','O'] as $g): ?>
                    <option <?= $p['golongan_darah']===$g?'selected':'' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="form-label">No. telepon</label>
            <input class="form-control" name="no_telp" value="<?= e($p['no_telp']) ?>" maxlength="15"></div>
        <div class="col-md-3"><label class="form-label">Email</label>
            <input type="email" class="form-control" name="email" value="<?= e($p['email']) ?>" maxlength="100"></div>
        <div class="col-12"><label class="form-label">Alamat</label>
            <textarea class="form-control" name="alamat" rows="2" required><?= e($p['alamat']) ?></textarea></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan data</button>
            <a class="btn btn-outline-secondary" href="pasien.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

/* ---- Daftar pasien dengan pencarian dan filter ---- */
$q  = trim($_GET['q'] ?? '');
$jk = $_GET['jk'] ?? '';
$where = []; $param = [];
if ($q !== '')  { $where[] = "(nama_pasien ILIKE ? OR no_rm ILIKE ? OR alamat ILIKE ?)"; array_push($param, "%$q%", "%$q%", "%$q%"); }
if ($jk !== '') { $where[] = "jenis_kelamin = ?"; $param[] = $jk; }
$sql = "SELECT * FROM pasien" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY no_rm";
$st = $pdo->prepare($sql);
$st->execute($param);
$data = $st->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Pasien</h1><p><?= count($data) ?> pasien ditemukan</p></div>
    <a class="btn btn-primary" href="pasien.php?aksi=tambah">Tambah pasien</a>
</div>

<section class="panel">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, No. RM, atau alamat"></div>
        <div class="col-md-3">
            <select class="form-select" name="jk">
                <option value="">Semua jenis kelamin</option>
                <option value="L" <?= $jk==='L'?'selected':'' ?>>Laki-laki</option>
                <option value="P" <?= $jk==='P'?'selected':'' ?>>Perempuan</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-secondary" href="pasien.php">Reset</a>
        </div>
    </form>
    <div class="tabel-bungkus">
    <table class="table table-hover tabel">
        <thead><tr><th>No. RM</th><th>Nama</th><th>JK</th><th>Umur</th><th>Gol. darah</th><th>No. telepon</th><th>Alamat</th><th></th></tr></thead>
        <tbody>
        <?php if (!$data): ?><tr><td colspan="8" class="kosong">Data pasien tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($data as $r): ?>
            <tr>
                <td><?= e($r['no_rm']) ?></td>
                <td><strong><?= e($r['nama_pasien']) ?></strong></td>
                <td><?= e($r['jenis_kelamin']) ?></td>
                <td><?= umur($r['tanggal_lahir']) ?> th</td>
                <td><?= e($r['golongan_darah'] ?: '-') ?></td>
                <td><?= e($r['no_telp'] ?: '-') ?></td>
                <td><?= e($r['alamat']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="pasien.php?aksi=ubah&amp;id=<?= (int)$r['id_pasien'] ?>">Ubah</a>
                    <form method="post" action="pasien.php?aksi=hapus" class="d-inline"
                          onsubmit="return confirm('Hapus pasien <?= e(addslashes($r['nama_pasien'])) ?>?')">
                        <input type="hidden" name="id_pasien" value="<?= (int)$r['id_pasien'] ?>">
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
