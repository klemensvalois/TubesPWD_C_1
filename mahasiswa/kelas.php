<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$conn     = db();
$id_mhs   = (int) $_SESSION['u']['id'];
$id_kelas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS lms_mahasiswa.materi_selesai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mhs_id INT NOT NULL,
    waktu DATETIME NOT NULL,
    UNIQUE KEY uq_materi_mhs (materi_id, mhs_id)
)");

if ($id_kelas > 0) {
    $stmt_kelas = mysqli_prepare($conn, "SELECT k.*, d.nama AS nama_dosen FROM lms_admin.kelas k JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id WHERE k.id = ?");
    mysqli_stmt_bind_param($stmt_kelas, 'ii', $id_mhs, $id_kelas);
    mysqli_stmt_execute($stmt_kelas);
    $res_kelas = mysqli_stmt_get_result($stmt_kelas);
    $kelas = mysqli_fetch_assoc($res_kelas);
    mysqli_stmt_close($stmt_kelas);
} else {
    $stmt_kelas = mysqli_prepare($conn, "SELECT k.*, d.nama AS nama_dosen FROM lms_admin.kelas k JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id ORDER BY k.id DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_kelas, 'i', $id_mhs);
    mysqli_stmt_execute($stmt_kelas);
    $res_kelas = mysqli_stmt_get_result($stmt_kelas);
    $kelas = mysqli_fetch_assoc($res_kelas);
    mysqli_stmt_close($stmt_kelas);

    if ($kelas) {
        $id_kelas = (int) $kelas['id'];
    } else {
        $id_kelas = 0;
    }
}

if (!$kelas) {
    flash('Anda belum terdaftar di kelas mana pun.');
    go('dashboard.php');
}

$jml_week = max(1, (int) ($kelas['jml_week'] ?? 1));

$rows_materi = [];
$stmt_materi = mysqli_prepare($conn, "SELECT m.*, ms.id AS selesai_id FROM lms_dosen.materi m LEFT JOIN lms_mahasiswa.materi_selesai ms ON ms.materi_id = m.id AND ms.mhs_id = ? WHERE m.kelas_id = ? ORDER BY m.week ASC, m.id ASC");
mysqli_stmt_bind_param($stmt_materi, 'ii', $id_mhs, $id_kelas);
mysqli_stmt_execute($stmt_materi);
$res_materi = mysqli_stmt_get_result($stmt_materi);
while ($row = mysqli_fetch_assoc($res_materi)) {
    $rows_materi[] = $row;
}
mysqli_stmt_close($stmt_materi);

$materi_week = [];
foreach ($rows_materi as $m) {
    $w = (int) $m['week'];
    $materi_week[$w][] = $m;
}

$rows_tugas = [];
$sql_tugas = "SELECT t.*, " . DL . " AS dl, p.id AS kumpul_id, p.file AS file_kumpul, p.waktu AS waktu_kumpul
              FROM lms_dosen.tugas t
              LEFT JOIN lms_mahasiswa.pengumpulan p ON p.tugas_id = t.id AND p.mhs_id = ?
              WHERE t.kelas_id = ?
              ORDER BY t.week ASC, t.id ASC";
$stmt_tugas = mysqli_prepare($conn, $sql_tugas);
mysqli_stmt_bind_param($stmt_tugas, 'iii', $id_mhs, $id_mhs, $id_kelas);
mysqli_stmt_execute($stmt_tugas);
$res_tugas = mysqli_stmt_get_result($stmt_tugas);
while ($row = mysqli_fetch_assoc($res_tugas)) {
    $rows_tugas[] = $row;
}
mysqli_stmt_close($stmt_tugas);

$tugas_week = [];
foreach ($rows_tugas as $t) {
    $w = (int) $t['week'];
    $tugas_week[$w][] = $t;
}

top($kelas['nama'], 'dashboard.php', false);
?>

<div class="course-header-box">
    <p class="course-bc">
        <a href="<?php echo BASE; ?>/dashboard.php">Home</a> &nbsp;/&nbsp;
        <span><?php echo e($kelas['kode']); ?></span>
    </p>
    <h1><?php echo e($kelas['nama']); ?></h1>
    <p class="mut">
        <?php echo e($kelas['kode'] . ' &mdash; ' . $kelas['tahun_ajaran']); ?>
        &middot; Dosen: <?php echo e($kelas['nama_dosen'] ?? '-'); ?>
    </p>
</div>

<?php
for ($w = 1; $w <= $jml_week; $w++) {
    if (isset($materi_week[$w])) {
        $list_m = $materi_week[$w];
    } else {
        $list_m = [];
    }

    if (isset($tugas_week[$w])) {
        $list_t = $tugas_week[$w];
    } else {
        $list_t = [];
    }

    $kosong = (count($list_m) === 0 && count($list_t) === 0);
?>
    <div class="week-sec">
        <div class="week-head">
            <span class="week-chevron">&#9662;</span>
            <h2>Week <?php echo $w; ?></h2>
        </div>

        <div class="week-body">
            <?php if ($kosong) { ?>
                <p class="mut week-empty">Belum ada materi atau tugas di Week <?php echo $w; ?>.</p>
            <?php } else { ?>

                <?php foreach ($list_m as $m) { ?>
                    <?php
                    $mid         = (int) $m['id'];
                    $sudahMateri = !empty($m['selesai_id']);
                    $ket         = trim((string) ($m['isi'] ?? ''));
                    $f_cek       = glob(__DIR__ . '/../uploads/materi/m_' . $mid . '.*');

                    if ($f_cek && isset($f_cek[0]) && is_file($f_cek[0])) {
                        $f_nama = basename($f_cek[0]);
                    } else {
                        $f_nama = '';
                    }

                    $urlBuka   = BASE . '/mahasiswa/detail_materi.php?id=' . $mid;
                    $urlToggle = BASE . '/mahasiswa/buka_materi.php?id=' . $mid . '&amp;toggle=1';
                    ?>
                    <div class="act-card">
                        <div class="act-top">
                            <div class="act-left">
                                <span class="act-icon act-icon-materi">&#9780;</span>
                                <div class="act-title-wrap">
                                    <a class="act-title" href="<?php echo $urlBuka; ?>">
                                        <?php echo e($m['judul']); ?>
                                    </a>
                                    <?php if ($f_nama !== '') { ?>
                                        <small class="mut" style="margin-left: 8px;">(Lampiran: <?php echo e($f_nama); ?>)</small>
                                    <?php } ?>
                                </div>
                            </div>

                            <div class="act-right">
                                <?php if ($sudahMateri) { ?>
                                    <a class="badge-done" href="<?php echo $urlToggle; ?>">&#10003; Done</a>
                                <?php } else { ?>
                                    <a class="badge-todo" href="<?php echo $urlToggle; ?>">Mark as done</a>
                                <?php } ?>
                            </div>
                        </div>

                        <?php if ($ket !== '') { ?>
                            <div class="act-desc"><?php echo nl2br(e($ket)); ?></div>
                        <?php } ?>
                    </div>
                <?php } ?>

                <?php foreach ($list_t as $t) { ?>
                    <?php
                    $sudahTugas = !empty($t['kumpul_id']);
                    $ket_t      = trim((string) ($t['deskripsi'] ?? ''));
                    $urlTugas   = BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $t['id'];
                    ?>
                    <div class="act-card">
                        <div class="act-top">
                            <div class="act-left">
                                <span class="act-icon act-icon-tugas">&#9998;</span>
                                <div class="act-title-wrap">
                                    <a class="act-title" href="<?php echo $urlTugas; ?>">
                                        <?php echo e($t['judul']); ?>
                                    </a>
                                </div>
                            </div>

                            <div class="act-right">
                                <?php if ($sudahTugas) { ?>
                                    <a class="badge-done" href="<?php echo $urlTugas; ?>">&#10003; Done</a>
                                <?php } else { ?>
                                    <a class="badge-todo" href="<?php echo $urlTugas; ?>">Kerjakan</a>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="act-meta">
                            <div><strong>Due:</strong> <?php echo e(hari($t['dl']) . ', ' . date('H:i', strtotime($t['dl']))); ?></div>
                            <?php if ($ket_t !== '') { ?>
                                <div class="act-meta-desc"><?php echo nl2br(e($ket_t)); ?></div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>

            <?php } ?>
        </div>
    </div>
<?php } ?>

<?php
bottom();
?>