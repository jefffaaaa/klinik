<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_dokter'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM dokter WHERE id_dokter = ?")->execute([$id]);
            setFlash('success', 'Data dokter berhasil dihapus.');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23503'
                ? 'Dokter tidak dapat dihapus karena sudah memiliki data pendaftaran.' : pesanError($ex));
        }
        redirect('dokter.php');
    }

    if ($aksi === 'simpan') {
        $d = [trim($_POST['nama_dokter']), $_POST['jenis_kelamin'], trim($_POST['no_sip']),
              trim($_POST['no_telp']) ?: null, (int)$_POST['id_poli']];
        if ($d[0] === '' || $d[2] === '' || !$d[4]) {
            setFlash('danger', 'Nama dokter, No. SIP, dan poli wajib diisi.');
            redirect($id ? "dokter.php?aksi=ubah&id=$id" : 'dokter.php?aksi=tambah');
        }
        try {
            if ($id) {
                $d[] = $id;
                $pdo->prepare("UPDATE dokter SET nama_dokter=?, jenis_kelamin=?, no_sip=?, no_telp=?, id_poli=?
                               WHERE id_dokter=?")->execute($d);
                setFlash('success', 'Data dokter berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO dokter (nama_dokter, jenis_kelamin, no_sip, no_telp, id_poli)
                               VALUES (?,?,?,?,?)")->execute($d);
                setFlash('success', 'Dokter baru berhasil ditambahkan.');
            }
            redirect('dokter.php');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23505' ? 'No. SIP sudah dipakai dokter lain.' : pesanError($ex));
            redirect($id ? "dokter.php?aksi=ubah&id=$id" : 'dokter.php?aksi=tambah');
        }
    }
}

$judul = 'Dokter'; $menu = 'dokter';
$daftar_poli = $pdo->query("SELECT id_poli, nama_poli FROM poli ORDER BY nama_poli")->fetchAll();

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_dokter'=>'', 'nama_dokter'=>'', 'jenis_kelamin'=>'L', 'no_sip'=>'', 'no_telp'=>'', 'id_poli'=>''];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM dokter WHERE id_dokter = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data dokter tidak ditemukan.'); redirect('dokter.php'); }
    }
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Tambah dokter' : 'Ubah data dokter' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="dokter.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_dokter" value="<?= e($p['id_dokter']) ?>">
        <div class="col-md-6"><label class="form-label">Nama dokter</label>
            <input class="form-control" name="nama_dokter" value="<?= e($p['nama_dokter']) ?>" required maxlength="100"></div>
        <div class="col-md-3"><label class="form-label">Jenis kelamin</label>
            <select class="form-select" name="jenis_kelamin">
                <option value="L" <?= $p['jenis_kelamin']==='L'?'selected':'' ?>>Laki-laki</option>
                <option value="P" <?= $p['jenis_kelamin']==='P'?'selected':'' ?>>Perempuan</option>
            </select></div>
        <div class="col-md-3"><label class="form-label">Poli</label>
            <select class="form-select" name="id_poli" required>
                <option value="">Pilih poli</option>
                <?php foreach ($daftar_poli as $pl): ?>
                    <option value="<?= (int)$pl['id_poli'] ?>" <?= (int)$p['id_poli']===(int)$pl['id_poli']?'selected':'' ?>><?= e($pl['nama_poli']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label">No. SIP</label>
            <input class="form-control" name="no_sip" value="<?= e($p['no_sip']) ?>" required maxlength="30"></div>
        <div class="col-md-6"><label class="form-label">No. telepon</label>
            <input class="form-control" name="no_telp" value="<?= e($p['no_telp']) ?>" maxlength="20"></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan data</button>
            <a class="btn btn-outline-secondary" href="dokter.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$q = trim($_GET['q'] ?? '');
$f_poli = (int)($_GET['poli'] ?? 0);
$where = []; $param = [];
if ($q !== '')   { $where[] = "(dk.nama_dokter ILIKE ? OR dk.no_sip ILIKE ?)"; array_push($param, "%$q%", "%$q%"); }
if ($f_poli > 0) { $where[] = "dk.id_poli = ?"; $param[] = $f_poli; }
$sql = "SELECT dk.*, pl.nama_poli FROM dokter dk JOIN poli pl ON pl.id_poli = dk.id_poli"
     . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY dk.id_dokter";
$st = $pdo->prepare($sql);
$st->execute($param);
$data = $st->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Dokter</h1><p><?= count($data) ?> dokter ditemukan</p></div>
    <a class="btn btn-primary" href="dokter.php?aksi=tambah">Tambah dokter</a>
</div>
<section class="panel">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama dokter atau No. SIP"></div>
        <div class="col-md-3">
            <select class="form-select" name="poli">
                <option value="0">Semua poli</option>
                <?php foreach ($daftar_poli as $pl): ?>
                    <option value="<?= (int)$pl['id_poli'] ?>" <?= $f_poli===(int)$pl['id_poli']?'selected':'' ?>><?= e($pl['nama_poli']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-secondary" href="dokter.php">Reset</a>
        </div>
    </form>
    <div class="tabel-bungkus">
    <table class="table table-hover tabel">
        <thead><tr><th>ID</th><th>Nama dokter</th><th>JK</th><th>Poli</th><th>No. SIP</th><th>No. telepon</th><th></th></tr></thead>
        <tbody>
        <?php if (!$data): ?><tr><td colspan="7" class="kosong">Data dokter tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($data as $r): ?>
            <tr>
                <td><?= (int)$r['id_dokter'] ?></td>
                <td><strong><?= e($r['nama_dokter']) ?></strong></td>
                <td><?= e($r['jenis_kelamin']) ?></td>
                <td><?= e($r['nama_poli']) ?></td>
                <td><?= e($r['no_sip']) ?></td>
                <td><?= e($r['no_telp'] ?: '-') ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="dokter.php?aksi=ubah&amp;id=<?= (int)$r['id_dokter'] ?>">Ubah</a>
                    <form method="post" action="dokter.php?aksi=hapus" class="d-inline"
                          onsubmit="return confirm('Hapus <?= e(addslashes($r['nama_dokter'])) ?>?')">
                        <input type="hidden" name="id_dokter" value="<?= (int)$r['id_dokter'] ?>">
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
