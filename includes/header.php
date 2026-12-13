<?php
require_once __DIR__ . '/fungsi.php';
/**
 * header.php : kerangka atas halaman (sidebar + judul).
 * Variabel yang diisi oleh halaman pemanggil: $judul, $menu
 */
$judul = $judul ?? 'Klinik';
$menu  = $menu  ?? '';

function itemMenu($kode, $url, $label, $aktif) {
    $kelas = $kode === $aktif ? 'nav-item aktif' : 'nav-item';
    return '<a class="' . $kelas . '" href="' . $url . '">' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Klinik Pratama Sehat</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a class="brand" href="index.php">
            <span class="brand-mark">+</span>
            <span>
                <strong>Klinik Pratama Sehat</strong>
                <small>Sistem Informasi Klinik</small>
            </span>
        </a>
        <nav>
            <div class="nav-grup">Layanan</div>
            <?= itemMenu('dashboard',   'index.php',        'Dashboard',   $menu) ?>
            <?= itemMenu('pendaftaran', 'pendaftaran.php',  'Pendaftaran', $menu) ?>
            <?= itemMenu('pemeriksaan', 'pemeriksaan.php',  'Pemeriksaan', $menu) ?>
            <div class="nav-grup">Data induk</div>
            <?= itemMenu('pasien', 'pasien.php', 'Pasien', $menu) ?>
            <?= itemMenu('dokter', 'dokter.php', 'Dokter', $menu) ?>
            <?= itemMenu('poli',   'poli.php',   'Poli',   $menu) ?>
            <?= itemMenu('obat',   'obat.php',   'Obat',   $menu) ?>
            <div class="nav-grup">Rekap</div>
            <?= itemMenu('laporan', 'laporan.php', 'Laporan', $menu) ?>
        </nav>
    </aside>

    <main class="konten">
        <?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
            <div class="alert alert-<?= e($f['tipe']) ?> alert-dismissible fade show" role="alert">
                <?= e($f['pesan']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
