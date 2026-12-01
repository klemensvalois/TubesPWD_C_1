<?php
require 'config.php';

if (empty($_SESSION['u']) || $_SESSION['u']['role'] === 'admin') {
    go('index.php');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('panduan.xhtml');
}

$u = $_SESSION['u'];

$nama      = trim($_POST['nama'] ?? '');
$nomor_id  = trim($_POST['nomor_id'] ?? '');
$email     = trim($_POST['email'] ?? '');
$kategori  = $_POST['kategori'] ?? '';
$pesan     = trim($_POST['pesan'] ?? '');
$perangkat = isset($_POST['perangkat']) && is_array($_POST['perangkat']) ? $_POST['perangkat'] : [];

$kategori_ok = ['profil', 'kelas', 'tugas', 'nilai'];
$perangkat   = array_values(array_intersect($perangkat, ['desktop', 'mobile']));

if ($nama === '' || $pesan === '' || !in_array($kategori, $kategori_ok, true)) {
    flash('Laporan gagal dikirim: nama dan deskripsi kendala wajib diisi.');
    go('dashboard.php');
}

q("INSERT INTO lms_admin.laporan (pelapor_role, pelapor_id, nama, nomor_id, email, kategori, perangkat, pesan)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
  [$u['role'], (int) $u['id'], $nama, $nomor_id, $email, $kategori, implode(',', $perangkat), $pesan]);

flash('Laporan berhasil dikirim ke admin. Terima kasih.');
go('dashboard.php');