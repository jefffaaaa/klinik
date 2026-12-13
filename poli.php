<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';

$aksi = $_GET['aksi'] ?? 'daftar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_poli'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM poli WHERE id_poli = ?")->execute([$id]);
            setFlash('success', 'Data poli berhasil dihapus.');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23503'
                ? 'Poli tidak dapat dihapus karena masih memiliki dokter.' : pesanError($ex));
        }
        redirect('poli.php');
    }

    if ($aksi === 'simpan') {
        $nama = trim($_POST['nama_poli']); $ruang = trim($_POST['ruangan']);
        if ($nama === '' || $ruang === '') {
            setFlash('danger', 'Nama poli dan ruangan wajib diisi.');
            redirect($id ? "poli.php?aksi=ubah&id=$id" : 'poli.php?aksi=tambah');
        }
        try {
            if ($id) {
                $pdo->prepare("UPDATE poli SET nama_poli=?, ruangan=? WHERE id_poli=?")->execute([$nama, $ruang, $id]);
                setFlash('success', 'Data poli berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO poli (nama_poli, ruangan) VALUES (?,?)")->execute([$nama, $ruang]);
                setFlash('success', 'Poli baru berhasil ditambahkan.');
            }
            redirect('poli.php');
        } catch (PDOException $ex) {
            setFlash('danger', $ex->getCode() === '23505' ? 'Nama poli sudah ada.' : pesanError($ex));
            redirect($id ? "poli.php?aksi=ubah&id=$id" : 'poli.php?aksi=tambah');
        }
    }
}

$judul = 'Poli'; $menu = 'poli';

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $p = ['id_poli' => '', 'nama_poli' => '', 'ruangan' => ''];
    if ($aksi === 'ubah') {
        $st = $pdo->prepare("SELECT * FROM poli WHERE id_poli = ?");
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $p = $st->fetch();
        if (!$p) { setFlash('danger', 'Data poli tidak ditemukan.'); redirect('poli.php'); }
    }
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="judul-halaman"><div><h1><?= $aksi === 'tambah' ? 'Tambah poli' : 'Ubah data poli' ?></h1></div></div>
    <section class="panel">
    <form method="post" action="poli.php?aksi=simpan" class="row g-3">
        <input type="hidden" name="id_poli" value="<?= e($p['id_poli']) ?>">
        <div class="col-md-6"><label class="form-label">Nama poli</label>
            <input class="form-control" name="nama_poli" value="<?= e($p['nama_poli']) ?>" required maxlength="50"></div>
        <div class="col-md-6"><label class="form-label">Ruangan</label>
            <input class="form-control" name="ruangan" value="<?= e($p['ruangan']) ?>" required maxlength="30"></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan data</button>
            <a class="btn btn-outline-secondary" href="poli.php">Batal</a>
        </div>
    </form>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// LEFT JOIN + COUNT : jumlah dokter pada setiap poli
$data = $pdo->query("
    SELECT pl.*, COUNT(dk.id_dokter) AS jumlah_dokter
    FROM poli pl
    LEFT JOIN dokter dk ON dk.id_poli = pl.id_poli
    GROUP BY pl.id_poli
    ORDER BY pl.id_poli")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <div><h1>Poli</h1><p><?= count($data) ?> unit pelayanan</p></div>
    <a class="btn btn-primary" href="poli.php?aksi=tambah">Tambah poli</a>
</div>
<section class="panel">
<div class="tabel-bungkus">
<table class="table table-hover tabel">
    <thead><tr><th>ID</th><th>Nama poli</th><th>Ruangan</th><th>Jumlah dokter</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data as $r): ?>
        <tr>
            <td><?= (int)$r['id_poli'] ?></td>
            <td><strong><?= e($r['nama_poli']) ?></strong></td>
            <td><?= e($r['ruangan']) ?></td>
            <td><?= (int)$r['jumlah_dokter'] ?></td>
            <td class="text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="poli.php?aksi=ubah&amp;id=<?= (int)$r['id_poli'] ?>">Ubah</a>
                <form method="post" action="poli.php?aksi=hapus" class="d-inline"
                      onsubmit="return confirm('Hapus poli <?= e(addslashes($r['nama_poli'])) ?>?')">
                    <input type="hidden" name="id_poli" value="<?= (int)$r['id_poli'] ?>">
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
