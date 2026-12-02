<?php
require '../config.php';
need('mahasiswa');

$conn      = db();
$id_mhs    = (int) $_SESSION['u']['id'];
$id_materi = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_toggle = isset($_GET['toggle']) && $_GET['toggle'] === '1';

if ($id_materi <= 0) {
    go('dashboard.php');
}

$stmt_materi = mysqli_prepare($conn, "SELECT m.* FROM lms_dosen.materi m JOIN lms_admin.kelas_mhs km ON km.kelas_id = m.kelas_id AND km.mhs_id = ? WHERE m.id = ?");
mysqli_stmt_bind_param($stmt_materi, 'ii', $id_mhs, $id_materi);
mysqli_stmt_execute($stmt_materi);
$res_materi = mysqli_stmt_get_result($stmt_materi);
$materi = mysqli_fetch_assoc($res_materi);
mysqli_stmt_close($stmt_materi);

if (!$materi) {
    flash('Materi tidak ditemukan.');
    go('dashboard.php');
}

if ($is_toggle) {
    $stmt_cek = mysqli_prepare($conn, "SELECT id FROM lms_mahasiswa.materi_selesai WHERE materi_id = ? AND mhs_id = ?");
    mysqli_stmt_bind_param($stmt_cek, 'ii', $id_materi, $id_mhs);
    mysqli_stmt_execute($stmt_cek);
    $res_cek = mysqli_stmt_get_result($stmt_cek);
    $cek = mysqli_fetch_assoc($res_cek);
    mysqli_stmt_close($stmt_cek);

    if ($cek) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM lms_mahasiswa.materi_selesai WHERE materi_id = ? AND mhs_id = ?");
        mysqli_stmt_bind_param($stmt_del, 'ii', $id_materi, $id_mhs);
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);
    } else {
        $stmt_ins = mysqli_prepare($conn, "INSERT IGNORE INTO lms_mahasiswa.materi_selesai (materi_id, mhs_id, waktu) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($stmt_ins, 'ii', $id_materi, $id_mhs);
        mysqli_stmt_execute($stmt_ins);
        mysqli_stmt_close($stmt_ins);
    }
    
    go('mahasiswa/kelas.php?id=' . (int) $materi['kelas_id']);
}

go('mahasiswa/detail_materi.php?id=' . $id_materi);
?>