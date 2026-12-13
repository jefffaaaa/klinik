<?php

$db_host = 'localhost';
$db_port = '5432';
$db_nama = 'klinik_db';
$db_user = 'postgres';
$db_pass = 'jefriaura';  

try {
    $pdo = new PDO(
        "pgsql:host=$db_host;port=$db_port;dbname=$db_nama",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // error SQL menjadi exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // hasil berupa array asosiatif
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('<h3>Koneksi database gagal</h3><p>' . htmlspecialchars($e->getMessage()) .
        '</p><p>Periksa pengaturan di <code>config/koneksi.php</code> dan pastikan ' .
        'ekstensi <code>pdo_pgsql</code> aktif di php.ini.</p>');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();   // dipakai untuk pesan notifikasi (flash message)
}
