<?php
require 'config.php';
header('Content-Type: text/plain; charset=utf-8');

echo "BASE terdeteksi : " . BASE . "\n";

$daftar_asset = ['style.css', 'app.js'];

foreach ($daftar_asset as $file) {
    $path = __DIR__ . '/assets/' . $file;
    
    if (is_file($path)) {
        $ukuran = filesize($path);
        echo "assets/$file : ADA (" . $ukuran . " byte)\n";
    } else {
        echo "assets/$file : TIDAK ADA\n";
    }
}

echo "Alamat CSS      : " . asset('style.css') . "  <- buka alamat ini di browser, harus tampil kode CSS\n\n";

$daftar_tabel = [
    'lms_admin'     => ['admin', 'fakultas', 'prodi', 'kelas', 'kelas_mhs'],
    'lms_dosen'     => ['dosen', 'materi', 'tugas', 'perpanjangan', 'nilai'],
    'lms_mahasiswa' => ['mahasiswa', 'pengumpulan']
];

$conn = db();

foreach ($daftar_tabel as $nama_db => $daftar) {
    foreach ($daftar as $nama_tabel) {
        try {
            // Menggunakan mysqli_query murni
            $query = "SELECT 1 FROM $nama_db.$nama_tabel LIMIT 1";
            mysqli_query($conn, $query);
            echo "OK      $nama_db.$nama_tabel\n";
        } catch (Exception $ex) {
            echo "HILANG  $nama_db.$nama_tabel\n";
        }
    }
}
?>