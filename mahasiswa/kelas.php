<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$id_mhs   = (int) $_SESSION['u']['id'];
$id_kelas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Pastikan tabel pencatat materi selesai tersedia
q("CREATE TABLE IF NOT EXISTS lms_mahasiswa.materi_selesai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mhs_id INT NOT NULL,
    waktu DATETIME NOT NULL,
    UNIQUE KEY uq_materi_mhs (materi_id, mhs_id)
)");

// Ambil kelas yang dipilih; jika ?id= kosong, otomatis ambil kelas pertama mahasiswa
if ($id_kelas > 0) {
    $kelas = q("SELECT k.*, d.nama AS nama_dosen
                FROM lms_admin.kelas k
                JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
                LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id
                WHERE k.id = ?", [$id_mhs, $id_kelas])->fetch();
} else {
    $kelas = q("SELECT k.*, d.nama AS nama_dosen
                FROM lms_admin.kelas k
                JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
                LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id
                ORDER BY k.id DESC LIMIT 1", [$id_mhs])->fetch();
    $id_kelas = $kelas ? (int) $kelas['id'] : 0;
}

if (!$kelas) {
    flash('Anda belum terdaftar di kelas mana pun.');
    go('dashboard.php');
}

$jml_week = max(1, (int) ($kelas['jml_week'] ?? 1));

// Ambil materi + status sudah dibuka
$rows_materi = q("SELECT m.*, ms.id AS selesai_id
                  FROM lms_dosen.materi m
                  LEFT JOIN lms_mahasiswa.materi_selesai ms ON ms.materi_id = m.id AND ms.mhs_id = ?
                  WHERE m.kelas_id = ?
                  ORDER BY m.week ASC, m.id ASC", [$id_mhs, $id_kelas])->fetchAll();
$materi_week = [];
for ($i = 0; $i < count($rows_materi); $i++) {
    $w = (int) $rows_materi[$i]['week'];
    $materi_week[$w][] = $rows_materi[$i];
}

// Ambil tugas + status pengumpulan
$rows_tugas = q("SELECT t.*, " . DL . " AS dl,
                        p.id AS kumpul_id, p.file AS file_kumpul, p.waktu AS waktu_kumpul
                 FROM lms_dosen.tugas t
                 LEFT JOIN lms_mahasiswa.pengumpulan p ON p.tugas_id = t.id AND p.mhs_id = ?
                 WHERE t.kelas_id = ?
                 ORDER BY t.week ASC, t.id ASC", [$id_mhs, $id_mhs, $id_kelas])->fetchAll();
$tugas_week = [];
for ($i = 0; $i < count($rows_tugas); $i++) {
    $w = (int) $rows_tugas[$i]['week'];
    $tugas_week[$w][] = $rows_tugas[$i];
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
    $list_m = $materi_week[$w] ?? [];
    $list_t = $tugas_week[$w] ?? [];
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

                <?php
                // Daftar Materi
                for ($i = 0; $i < count($list_m); $i++) {
                    $m           = $list_m[$i];
                    $mid         = (int) $m['id'];
                    $sudahMateri = !empty($m['selesai_id']);
                    $ket         = trim((string) ($m['isi'] ?? ''));
                    $f_cek       = glob(__DIR__ . '/../uploads/materi/m_' . $mid . '.*');
                    $f_nama      = ($f_cek && isset($f_cek[0]) && is_file($f_cek[0])) ? basename($f_cek[0]) : '';
                    $urlBuka     = BASE . '/mahasiswa/detail_materi.php?id=' . $mid;
                    $urlToggle   = BASE . '/mahasiswa/buka_materi.php?id=' . $mid . '&amp;toggle=1';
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

                <?php
                // Daftar Tugas
                for ($i = 0; $i < count($list_t); $i++) {
                    $t          = $list_t[$i];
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