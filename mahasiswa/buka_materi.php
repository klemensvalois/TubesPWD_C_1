<?php
require '../config.php';
need('mahasiswa');

$id_mhs    = (int) $_SESSION['u']['id'];
$id_materi = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_toggle = isset($_GET['toggle']) && $_GET['toggle'] === '1';

if ($id_materi <= 0) {
    go('dashboard.php');
}

$materi = q("SELECT m.*
             FROM lms_dosen.materi m
             JOIN lms_admin.kelas_mhs km ON km.kelas_id = m.kelas_id AND km.mhs_id = ?
             WHERE m.id = ?", [$id_mhs, $id_materi])->fetch();

if (!$materi) {
    flash('Materi tidak ditemukan.');
    go('dashboard.php');
}

if ($is_toggle) {
    $cek = q("SELECT id FROM lms_mahasiswa.materi_selesai WHERE materi_id = ? AND mhs_id = ?", [$id_materi, $id_mhs])->fetch();
    if ($cek) {
        q("DELETE FROM lms_mahasiswa.materi_selesai WHERE materi_id = ? AND mhs_id = ?", [$id_materi, $id_mhs]);
    } else {
        q("INSERT IGNORE INTO lms_mahasiswa.materi_selesai (materi_id, mhs_id, waktu) VALUES (?, ?, NOW())", [$id_materi, $id_mhs]);
    }
    go('mahasiswa/kelas.php?id=' . (int) $materi['kelas_id']);
}

go('mahasiswa/detail_materi.php?id=' . $id_materi);
?>