<?php
/** Fungsi bantu yang dipakai di seluruh halaman. */

// Mengamankan teks sebelum ditampilkan di HTML (mencegah XSS)
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tgl($tanggal) {
    return $tanggal ? date('d/m/Y', strtotime($tanggal)) : '-';
}

function umur($tanggalLahir) {
    return (new DateTime($tanggalLahir))->diff(new DateTime())->y;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function setFlash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function badgeStatus($status) {
    $kelas = [
        'Menunggu'  => 'status-menunggu',
        'Diperiksa' => 'status-diperiksa',
        'Selesai'   => 'status-selesai',
        'Batal'     => 'status-batal',
    ][$status] ?? 'status-batal';
    return '<span class="status ' . $kelas . '">' . e($status) . '</span>';
}

// Mengubah error database menjadi pesan yang mudah dipahami pengguna
function pesanError(PDOException $ex, $default = 'Terjadi kesalahan pada database.') {
    $kode = $ex->getCode();
    if ($kode === '23503') {
        return 'Data tidak dapat diproses karena masih berhubungan dengan data lain (pelanggaran Foreign Key).';
    }
    if ($kode === '23505') {
        return 'Data sudah ada. Nilai yang harus unik (misalnya No. RM, No. SIP, nama) tidak boleh sama.';
    }
    if ($kode === '23514') {
        return 'Nilai yang dimasukkan tidak memenuhi aturan (CHECK constraint).';
    }
    return $default;
}
