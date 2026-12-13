<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_obat'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM obat WHERE id_obat = ?")->execute([$id]);
            setFlash('success', 'Data obat berhasil dihapus.');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23503'
                ? 'Obat tidak dapat dihapus karena sudah pernah diresepkan.' : pesanError($ex));
        }
        redirect('obat.php');
    }

    if ($aksi === 'simpan') {
        $d = [trim($_POST['nama_obat']), trim($_POST['satuan']), $_POST['harga'], $_POST['stok']];
        if ($d[0] === '' || $d[1] === '' || $d[2] === '' || $d[3] === '') {
            setFlash('danger', 'Semua kolom obat wajib diisi.');
            redirect($id ? "obat.php?aksi=ubah&id=$id" : 'obat.php?aksi=tambah');
        }
        try {
            if ($id) {
                $d[] = $id;
                $pdo->prepare("UPDATE obat SET nama_obat=?, satuan=?, harga=?, stok=? WHERE id_obat=?")->execute($d);
                setFlash('success', 'Data obat berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO obat (nama_obat, satuan, harga, stok) VALUES (?,?,?,?)")->execute($d);
                setFlash('success', 'Obat baru berhasil ditambahkan.');
            }
            redirect('obat.php');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23505' ? 'Nama obat sudah ada.' : pesanError($ex));
            redirect($id ? "obat.php?aksi=ubah&id=$id" : 'obat.php?aksi=tambah');
        }
    }
}

$judul = 'Obat'; $menu = 'obat';

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_obat'=>'', 'nama_obat'=>'', 'satuan'=>'tablet', 'harga'=>'', 'stok'=>''];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM obat WHERE id_obat = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data obat tidak ditemukan.'); redirect('obat.php'); }
    }
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Tambah obat' : 'Ubah data obat' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="obat.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_obat" value="<?= e($p['id_obat']) ?>">
        <div class="col-md-6"><label class="form-label">Nama obat</label>
            <input class="form-control" name="nama_obat" value="<?= e($p['nama_obat']) ?>" required maxlength="100"></div>
        <div class="col-md-2"><label class="form-label">Satuan</label>
            <input class="form-control" name="satuan" value="<?= e($p['satuan']) ?>" required maxlength="20"></div>
        <div class="col-md-2"><label class="form-label">Harga (Rp)</label>
            <input type="number" min="0" step="100" class="form-control" name="harga" value="<?= e($p['harga'] === '' ? '' : (int)$p['harga']) ?>" required></div>
        <div class="col-md-2"><label class="form-label">Stok</label>
            <input type="number" min="0" class="form-control" name="stok" value="<?= e($p['stok']) ?>" required></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan data</button>
            <a class="btn btn-outline-secondary" href="obat.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$q = trim($_GET['q'] ?? '');
$tipis = ($_GET['stok'] ?? '') === 'tipis';
$where = []; $param = [];
if ($q !== '') { $where[] = "nama_obat ILIKE ?"; $param[] = "%$q%"; }
if ($tipis)    { $where[] = "stok < 30"; }
$sql = "SELECT * FROM obat" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY nama_obat";
$st = $pdo->prepare($sql);
$st->execute($param);
$data = $st->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Obat</h1><p><?= count($data) ?> obat ditemukan</p></div>
    <a class="btn btn-primary" href="obat.php?aksi=tambah">Tambah obat</a>
</div>
<section class="panel">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama obat"></div>
        <div class="col-md-3">
            <select class="form-select" name="stok">
                <option value="">Semua stok</option>
                <option value="tipis" <?= $tipis?'selected':'' ?>>Stok menipis (&lt; 30)</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-secondary" href="obat.php">Reset</a>
        </div>
    </form>
    <div class="tabel-bungkus">
    <table class="table table-hover tabel">
        <thead><tr><th>ID</th><th>Nama obat</th><th>Satuan</th><th class="text-end">Harga</th><th class="text-end">Stok</th><th></th></tr></thead>
        <tbody>
        <?php if (!$data): ?><tr><td colspan="6" class="kosong">Data obat tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($data as $r): ?>
            <tr>
                <td><?= (int)$r['id_obat'] ?></td>
                <td><strong><?= e($r['nama_obat']) ?></strong></td>
                <td><?= e($r['satuan']) ?></td>
                <td class="angka"><?= rupiah($r['harga']) ?></td>
                <td class="angka <?= $r['stok'] < 30 ? 'stok-tipis' : '' ?>"><?= (int)$r['stok'] ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="obat.php?aksi=ubah&amp;id=<?= (int)$r['id_obat'] ?>">Ubah</a>
                    <form method="post" action="obat.php?aksi=hapus" class="d-inline"
                          onsubmit="return confirm('Hapus obat <?= e(addslashes($r['nama_obat'])) ?>?')">
                        <input type="hidden" name="id_obat" value="<?= (int)$r['id_obat'] ?>">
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
