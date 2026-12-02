<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$conn      = db();
$id_mhs    = (int) $_SESSION['u']['id'];
$id_materi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_materi <= 0) {
    flash('Materi tidak ditemukan.');
    go('dashboard.php');
}

$stmt_materi = mysqli_prepare($conn, "SELECT m.*, k.id AS kelas_id, k.kode AS kode_kelas, k.nama AS nama_kelas, d.nama AS nama_dosen FROM lms_dosen.materi m JOIN lms_admin.kelas k ON k.id = m.kelas_id JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? LEFT JOIN lms_dosen.dosen d ON d.id = m.dosen_id WHERE m.id = ?");
mysqli_stmt_bind_param($stmt_materi, 'ii', $id_mhs, $id_materi);
mysqli_stmt_execute($stmt_materi);
$res_materi = mysqli_stmt_get_result($stmt_materi);
$materi = mysqli_fetch_assoc($res_materi);
mysqli_stmt_close($stmt_materi);

if (!$materi) {
    flash('Anda tidak memiliki akses ke materi ini.');
    go('dashboard.php');
}

$stmt_done = mysqli_prepare($conn, "INSERT IGNORE INTO lms_mahasiswa.materi_selesai (materi_id, mhs_id, waktu) VALUES (?, ?, NOW())");
mysqli_stmt_bind_param($stmt_done, 'ii', $id_materi, $id_mhs);
mysqli_stmt_execute($stmt_done);
mysqli_stmt_close($stmt_done);

$f_cek = glob(__DIR__ . '/../uploads/materi/m_' . $id_materi . '.*');

if ($f_cek && isset($f_cek[0]) && is_file($f_cek[0])) {
    $f_nama = basename($f_cek[0]);
} else {
    $f_nama = '';
}

$ket = trim((string) ($materi['isi'] ?? ''));

top($materi['judul'], 'dashboard.php', false);
?>

<div class="box">
    <p class="course-bc">
        <a href="<?php echo BASE; ?>/dashboard.php">Home</a> &nbsp;/&nbsp;
        <a href="<?php echo BASE . '/mahasiswa/kelas.php?id=' . (int) $materi['kelas_id']; ?>"><?php echo e($materi['nama_kelas']); ?></a> &nbsp;/&nbsp;
        <span>Week <?php echo (int) $materi['week']; ?></span> &nbsp;/&nbsp;
        <span><?php echo e($materi['judul']); ?></span>
    </p>

    <div class="assign-head">
        <span class="act-icon act-icon-materi">&#9780;</span>
        <div class="assign-head-info">
            <h1><?php echo e($materi['judul']); ?></h1>
        </div>
        <span class="badge-done">&#10003; Done</span>
    </div>

    <p class="mut" style="margin-top: 8px; clear: both;">
        <?php echo e($materi['nama_kelas'] . ' (' . $materi['kode_kelas'] . ')'); ?>
        &middot; Week <?php echo (int) $materi['week']; ?>
        &middot; Dosen: <?php echo e($materi['nama_dosen'] ?? '-'); ?>
        <?php if (!empty($materi['dibuat'])) { ?>
            &middot; Diunggah: <?php echo e(hari($materi['dibuat'])); ?>
        <?php } ?>
    </p>

    <?php if ($ket !== '') { ?>
        <div class="act-meta" style="margin-top: 14px;">
            <?php echo nl2br(e($ket)); ?>
        </div>
    <?php } ?>

    <div style="margin-top: 18px;">
        <?php if ($f_nama !== '') { ?>
            <a class="btn blue" href="<?php echo BASE . '/uploads/materi/' . e($f_nama); ?>" target="_blank">
                &#8595; Buka / Unduh Materi (<?php echo e($f_nama); ?>)
            </a>
        <?php } else { ?>
            <span class="mut">Materi ini tidak memiliki file lampiran.</span>
        <?php } ?>

        <a class="btn" href="<?php echo BASE . '/mahasiswa/kelas.php?id=' . (int) $materi['kelas_id']; ?>" style="margin-left: 8px;">Kembali ke Kelas</a>
    </div>
</div>

<?php
bottom();
?>