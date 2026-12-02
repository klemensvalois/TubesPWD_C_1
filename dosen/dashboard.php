<?php
require '../config.php';
need('dosen');
require '../includes/layout.php';

$id_dosen = (int) $_SESSION['u']['id'];
$nama_dsn = $_SESSION['u']['nama'];
$conn     = db();

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS lms_mahasiswa.materi_selesai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mhs_id INT NOT NULL,
    waktu DATETIME NOT NULL,
    UNIQUE KEY uq_materi_mhs (materi_id, mhs_id)
)");

$stmt_kelas = mysqli_prepare($conn, "SELECT k.id, k.kode, k.nama, k.tahun_ajaran, k.jml_week,
                        (SELECT COUNT(*) FROM lms_admin.kelas_mhs km WHERE km.kelas_id = k.id) AS jml_mhs,
                        (SELECT COUNT(*) FROM lms_dosen.materi m WHERE m.kelas_id = k.id AND m.dosen_id = k.dosen_id) AS jml_materi,
                        (SELECT COUNT(*) FROM lms_dosen.tugas t WHERE t.kelas_id = k.id AND t.dosen_id = k.dosen_id) AS jml_tugas,
                        (SELECT AVG(n.nilai)
                         FROM lms_dosen.nilai n
                         JOIN lms_dosen.tugas t ON t.id = n.tugas_id
                         WHERE t.kelas_id = k.id AND t.dosen_id = k.dosen_id) AS rata_nilai,
                        (SELECT COUNT(*)
                         FROM lms_dosen.nilai n
                         JOIN lms_dosen.tugas t ON t.id = n.tugas_id
                         WHERE t.kelas_id = k.id AND t.dosen_id = k.dosen_id) AS jml_nilai_kelas,
                        (SELECT COUNT(*)
                         FROM lms_mahasiswa.materi_selesai ms
                         JOIN lms_dosen.materi m ON m.id = ms.materi_id
                         WHERE m.kelas_id = k.id AND m.dosen_id = k.dosen_id) AS jml_baca
                 FROM lms_admin.kelas k
                 WHERE k.dosen_id = ?
                 ORDER BY k.id DESC");
mysqli_stmt_bind_param($stmt_kelas, 'i', $id_dosen);
mysqli_stmt_execute($stmt_kelas);
$res_kelas = mysqli_stmt_get_result($stmt_kelas);

$kelas_list = [];
while ($row = mysqli_fetch_assoc($res_kelas)) {
    $kelas_list[] = $row;
}
mysqli_stmt_close($stmt_kelas);

$stmt_mhs = mysqli_prepare($conn, "SELECT COUNT(DISTINCT km.mhs_id) AS c FROM lms_admin.kelas_mhs km JOIN lms_admin.kelas k ON k.id = km.kelas_id WHERE k.dosen_id = ?");
mysqli_stmt_bind_param($stmt_mhs, 'i', $id_dosen);
mysqli_stmt_execute($stmt_mhs);
$res_mhs = mysqli_stmt_get_result($stmt_mhs);
$row_mhs = mysqli_fetch_assoc($res_mhs);
$total_mhs_unik = (int) $row_mhs['c'];
mysqli_stmt_close($stmt_mhs);

$stmt_ext = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM lms_dosen.perpanjangan p JOIN lms_dosen.tugas t ON t.id = p.tugas_id WHERE t.dosen_id = ? AND p.deadline_baru >= NOW()");
mysqli_stmt_bind_param($stmt_ext, 'i', $id_dosen);
mysqli_stmt_execute($stmt_ext);
$res_ext = mysqli_stmt_get_result($stmt_ext);
$row_ext = mysqli_fetch_assoc($res_ext);
$total_ext_aktif = (int) $row_ext['c'];
mysqli_stmt_close($stmt_ext);

$stmt_kumpul = mysqli_prepare($conn, "SELECT p.id, p.waktu, t.deadline, n.nilai,
                         COALESCE((SELECT MAX(pr.deadline_baru)
                                   FROM lms_dosen.perpanjangan pr
                                   WHERE pr.tugas_id = t.id AND pr.mhs_id = p.mhs_id), t.deadline) AS dl_efektif
                  FROM lms_mahasiswa.pengumpulan p
                  JOIN lms_dosen.tugas t ON t.id = p.tugas_id
                  LEFT JOIN lms_dosen.nilai n ON n.tugas_id = p.tugas_id AND n.mhs_id = p.mhs_id
                  WHERE t.dosen_id = ?");
mysqli_stmt_bind_param($stmt_kumpul, 'i', $id_dosen);
mysqli_stmt_execute($stmt_kumpul);
$res_kumpul = mysqli_stmt_get_result($stmt_kumpul);

$kumpul_rows = [];
while ($row = mysqli_fetch_assoc($res_kumpul)) {
    $kumpul_rows[] = $row;
}
mysqli_stmt_close($stmt_kumpul);

$total_kumpul  = count($kumpul_rows);
$sudah_dinilai = 0;
$belum_dinilai = 0;
$tepat_waktu   = 0;
$terlambat     = 0;
$sum_semua     = 0;

foreach ($kumpul_rows as $kr) {
    if ($kr['nilai'] !== null && $kr['nilai'] !== '') {
        $sudah_dinilai++;
        $sum_semua += (float) $kr['nilai'];
    } else {
        $belum_dinilai++;
    }
    
    if (!empty($kr['waktu']) && strtotime($kr['waktu']) <= strtotime($kr['dl_efektif'])) {
        $tepat_waktu++;
    } else {
        $terlambat++;
    }
}

if ($total_kumpul > 0) {
    $persen_dinilai = round(($sudah_dinilai / $total_kumpul) * 100);
    $persen_tepat   = round(($tepat_waktu / $total_kumpul) * 100);
} else {
    $persen_dinilai = 0;
    $persen_tepat   = 0;
}

$total_kelas   = count($kelas_list);
$total_materi  = 0;
$total_tugas   = 0;
$target_kumpul = 0;

if ($total_kelas > 0) {
    $sem_aktif = $kelas_list[0]['tahun_ajaran'];
} else {
    $sem_aktif = date('Y');
}

$mk_tertinggi  = '-';
$nilai_max_mk  = -1;

foreach ($kelas_list as $kl) {
    $total_materi  += (int) $kl['jml_materi'];
    $total_tugas   += (int) $kl['jml_tugas'];
    $target_kumpul += ((int) $kl['jml_mhs'] * (int) $kl['jml_tugas']);
    
    if ($kl['rata_nilai'] !== null && (float) $kl['rata_nilai'] > $nilai_max_mk) {
        $nilai_max_mk = (float) $kl['rata_nilai'];
        $mk_tertinggi = $kl['kode'] . ' (' . number_format($nilai_max_mk, 1) . ')';
    }
}

if ($target_kumpul > 0) {
    $rasio_kumpul = min(100, round(($total_kumpul / $target_kumpul) * 100));
} else {
    $rasio_kumpul = 0;
}

if ($sudah_dinilai > 0) {
    $rata_umum = number_format($sum_semua / $sudah_dinilai, 1);
} else {
    $rata_umum = '-';
}

$stmt_antrean = mysqli_prepare($conn, "SELECT p.tugas_id, p.waktu, m.nama AS nama_mhs, m.npm,
                     t.judul AS judul_tugas, t.kelas_id, t.week, k.kode AS kode_kelas
              FROM lms_mahasiswa.pengumpulan p
              JOIN lms_dosen.tugas t ON t.id = p.tugas_id
              JOIN lms_admin.kelas k ON k.id = t.kelas_id
              JOIN lms_mahasiswa.mahasiswa m ON m.id = p.mhs_id
              LEFT JOIN lms_dosen.nilai n ON n.tugas_id = p.tugas_id AND n.mhs_id = p.mhs_id
              WHERE t.dosen_id = ? AND n.nilai IS NULL
              ORDER BY p.waktu DESC
              LIMIT 6");
mysqli_stmt_bind_param($stmt_antrean, 'i', $id_dosen);
mysqli_stmt_execute($stmt_antrean);
$res_antrean = mysqli_stmt_get_result($stmt_antrean);

$antrean = [];
while ($row = mysqli_fetch_assoc($res_antrean)) {
    $antrean[] = $row;
}
mysqli_stmt_close($stmt_antrean);

$stmt_deadlines = mysqli_prepare($conn, "SELECT t.id, t.kelas_id, t.week, t.judul, t.deadline, k.kode AS kode_kelas,
                       (SELECT COUNT(*) FROM lms_mahasiswa.pengumpulan p WHERE p.tugas_id = t.id) AS jml_kumpul,
                       (SELECT COUNT(*) FROM lms_admin.kelas_mhs km WHERE km.kelas_id = t.kelas_id) AS jml_mhs
                FROM lms_dosen.tugas t
                JOIN lms_admin.kelas k ON k.id = t.kelas_id
                WHERE t.dosen_id = ?
                ORDER BY (t.deadline >= NOW()) DESC, t.deadline ASC
                LIMIT 5");
mysqli_stmt_bind_param($stmt_deadlines, 'i', $id_dosen);
mysqli_stmt_execute($stmt_deadlines);
$res_deadlines = mysqli_stmt_get_result($stmt_deadlines);

$deadlines = [];
while ($row = mysqli_fetch_assoc($res_deadlines)) {
    $deadlines[] = $row;
}
mysqli_stmt_close($stmt_deadlines);

top('Dashboard', 'dosen/dashboard.php', false, ['dosen-dashboard.css']);
?>

<div class="dd-wrap">
    <div class="dd-top">
        <div>
            <h1>Dashboard Pengajaran</h1>
            <p class="dd-meta">
                <?php echo e($nama_dsn); ?> &middot; Periode <strong><?php echo e($sem_aktif); ?></strong>
            </p>
        </div>
        <div class="dd-actions">
            <a class="dd-btn" href="<?php echo BASE; ?>/dosen/kelas.php">Kelola Kelas</a>
            <a class="dd-btn dd-btn-primary" href="<?php echo BASE; ?>/dosen/nilai.php">Buka Penilaian</a>
        </div>
    </div>

    <div class="dd-kpi-strip">
        <div class="dd-kpi">
            <span class="dd-kpi-lbl">Kelas Diampu</span>
            <strong class="dd-kpi-val"><?php echo $total_kelas; ?></strong>
            <span class="dd-kpi-sub"><?php echo $total_mhs_unik; ?> mahasiswa terdaftar</span>
        </div>
        <div class="dd-kpi">
            <span class="dd-kpi-lbl">Perlu Dinilai</span>
            <?php if ($belum_dinilai > 0) { ?>
                <strong class="dd-kpi-val is-alert"><?php echo $belum_dinilai; ?></strong>
            <?php } else { ?>
                <strong class="dd-kpi-val"><?php echo $belum_dinilai; ?></strong>
            <?php } ?>
            <span class="dd-kpi-sub">dari <?php echo $total_kumpul; ?> tugas terkumpul</span>
        </div>
        <div class="dd-kpi">
            <span class="dd-kpi-lbl">Materi &amp; Tugas</span>
            <strong class="dd-kpi-val"><?php echo $total_materi . ' / ' . $total_tugas; ?></strong>
            <span class="dd-kpi-sub">materi / tugas terbit</span>
        </div>
        <div class="dd-kpi">
            <span class="dd-kpi-lbl">Rata-rata Nilai</span>
            <strong class="dd-kpi-val"><?php echo $rata_umum; ?></strong>
            <span class="dd-kpi-sub"><?php echo $total_ext_aktif; ?> perpanjangan aktif</span>
        </div>
    </div>

    <div class="dd-main-grid">
        <div class="dd-col">
            <div class="dd-panel">
                <div class="dd-panel-head">
                    <div>
                        <h2>Antrean Koreksi</h2>
                        <p class="dd-panel-sub">Pengumpulan terbaru yang belum diberi nilai</p>
                    </div>
                    <a class="dd-more" href="<?php echo BASE; ?>/dosen/nilai.php">Lihat semua &rsaquo;</a>
                </div>

                <?php if (count($antrean) === 0) { ?>
                    <div class="dd-empty">Semua tugas yang masuk sudah selesai dinilai.</div>
                <?php } else { ?>
                    <table class="dd-table">
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Kelas</th>
                            <th>Tugas</th>
                            <th>Dikumpulkan</th>
                            <th></th>
                        </tr>
                        <?php foreach ($antrean as $a) { 
                            $url = BASE . '/dosen/nilai.php?k=' . (int) $a['kelas_id'] . '&amp;w=' . (int) $a['week'] . '&amp;t=' . (int) $a['tugas_id'];
                        ?>
                            <tr>
                                <td>
                                    <span class="dd-cell-main"><?php echo e($a['nama_mhs']); ?></span>
                                    <span class="dd-cell-sub"><?php echo e($a['npm']); ?></span>
                                </td>
                                <td><span class="dd-code"><?php echo e($a['kode_kelas']); ?></span></td>
                                <td>
                                    <span class="dd-cell-main"><?php echo e($a['judul_tugas']); ?></span>
                                    <span class="dd-cell-sub">Week <?php echo (int) $a['week']; ?></span>
                                </td>
                                <td><span class="dd-cell-sub"><?php echo e(date('j M, H:i', strtotime($a['waktu']))); ?></span></td>
                                <td style="text-align:right;"><a class="dd-btn-xs" href="<?php echo $url; ?>">Nilai</a></td>
                            </tr>
                        <?php } ?>
                    </table>
                <?php } ?>
            </div>

            <div class="dd-panel">
                <div class="dd-panel-head">
                    <div>
                        <h2>Rata-rata Nilai per Mata Kuliah</h2>
                        <p class="dd-panel-sub">Skala 0 &ndash; 100 berdasarkan tugas yang sudah dinilai</p>
                    </div>
                    <a class="dd-more" href="<?php echo BASE; ?>/dosen/nilai.php">Rekap nilai &rsaquo;</a>
                </div>

                <?php if ($total_kelas === 0) { ?>
                    <div class="dd-empty">Belum ada kelas yang diampu.</div>
                <?php } else { ?>
                    <div class="dd-chart">
                        <div class="dd-axis">
                            <span>100</span>
                            <span>75</span>
                            <span>50</span>
                            <span>25</span>
                            <span>0</span>
                        </div>
                        <?php foreach ($kelas_list as $kl) { 
                            $ada   = ($kl['rata_nilai'] !== null);
                            if ($ada) {
                                $rata  = round((float) $kl['rata_nilai'], 1);
                                $t_bar = max(4, min(100, round($rata)));
                                $lbl_v = number_format($rata, 1);
                            } else {
                                $rata  = 0;
                                $t_bar = 2;
                                $lbl_v = '-';
                            }
                        ?>
                            <div class="dd-bar-col">
                                <span class="dd-bar-num"><?php echo $lbl_v; ?></span>
                                <div class="dd-bar<?php echo $ada ? '' : ' is-empty'; ?>" style="height: <?php echo $t_bar; ?>%;">
                                    <div class="dd-tip">
                                        <strong><?php echo e($kl['nama']); ?></strong><br />
                                        Rata-rata: <?php echo $lbl_v; ?> / 100<br />
                                        Sudah dinilai: <?php echo (int) $kl['jml_nilai_kelas']; ?> tugas
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="dd-chart-labels">
                        <?php foreach ($kelas_list as $kl) { ?>
                            <span title="<?php echo e($kl['nama']); ?>"><?php echo e($kl['kode']); ?></span>
                        <?php } ?>
                    </div>

                    <div class="dd-chart-foot">
                        <span>Rata-rata keseluruhan: <strong><?php echo $rata_umum; ?> / 100</strong></span>
                        <span>Nilai tertinggi: <strong><?php echo e($mk_tertinggi); ?></strong></span>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="dd-col">
            <div class="dd-panel">
                <div class="dd-panel-head">
                    <div>
                        <h2>Ringkasan Pengumpulan</h2>
                    </div>
                </div>

                <div class="dd-metric-block">
                    <div class="dd-metric-row">
                        <span>Progres Penilaian</span>
                        <strong><?php echo $persen_dinilai; ?>%</strong>
                    </div>
                    <div class="dd-track">
                        <div class="dd-fill-navy" style="width: <?php echo $persen_dinilai; ?>%;"></div>
                    </div>
                    <div class="dd-legend">
                        <span><i class="dd-dot" style="background:#1b365d;"></i>Sudah dinilai: <?php echo $sudah_dinilai; ?></span>
                        <span><i class="dd-dot" style="background:#e9edf3;"></i>Belum: <?php echo $belum_dinilai; ?></span>
                    </div>
                </div>

                <div class="dd-metric-block">
                    <div class="dd-metric-row">
                        <span>Partisipasi Kumpul</span>
                        <strong><?php echo $rasio_kumpul; ?>%</strong>
                    </div>
                    <div class="dd-track">
                        <div class="dd-fill-gold" style="width: <?php echo $rasio_kumpul; ?>%;"></div>
                    </div>
                    <div class="dd-legend">
                        <span>Terkumpul: <?php echo $total_kumpul; ?> dari <?php echo $target_kumpul; ?> slot</span>
                    </div>
                </div>

                <div class="dd-metric-block">
                    <div class="dd-metric-row">
                        <span>Ketepatan Waktu</span>
                        <strong><?php echo $persen_tepat; ?>%</strong>
                    </div>
                    <div class="dd-track">
                        <div class="dd-fill-green" style="width: <?php echo $persen_tepat; ?>%;"></div>
                    </div>
                    <div class="dd-legend">
                        <span><i class="dd-dot" style="background:#1f7a53;"></i>Tepat waktu: <?php echo $tepat_waktu; ?></span>
                        <span>Terlambat: <?php echo $terlambat; ?></span>
                    </div>
                </div>
            </div>

            <div class="dd-panel">
                <div class="dd-panel-head">
                    <div>
                        <h2>Progres Baca Materi</h2>
                        <p class="dd-panel-sub">Berdasarkan tanda selesai mahasiswa</p>
                    </div>
                </div>

                <?php if ($total_kelas === 0) { ?>
                    <div class="dd-empty">Belum ada kelas aktif.</div>
                <?php } else { ?>
                    <div class="dd-prog-list">
                        <?php foreach ($kelas_list as $kl) { 
                            $target = (int) $kl['jml_mhs'] * (int) $kl['jml_materi'];
                            if ($target > 0) {
                                $pct = min(100, round(((int) $kl['jml_baca'] / $target) * 100));
                            } else {
                                $pct = 0;
                            }
                        ?>
                            <div>
                                <div class="dd-prog-top">
                                    <a href="<?php echo BASE . '/dosen/kelas.php?id=' . (int) $kl['id']; ?>">
                                        <?php echo e($kl['nama']); ?> <small class="mut">(<?php echo e($kl['kode']); ?>)</small>
                                    </a>
                                    <span><?php echo $pct; ?>%</span>
                                </div>
                                <div class="dd-track">
                                    <div class="dd-fill-navy" style="width: <?php echo $pct; ?>%;"></div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

            <div class="dd-panel">
                <div class="dd-panel-head">
                    <div>
                        <h2>Jadwal Deadline Tugas</h2>
                    </div>
                    <a class="dd-more" href="<?php echo BASE; ?>/dosen/kelas.php">Kelola &rsaquo;</a>
                </div>

                <?php if (count($deadlines) === 0) { ?>
                    <div class="dd-empty">Belum ada tugas yang dibuat.</div>
                <?php } else { ?>
                    <ul class="dd-dl-list">
                        <?php foreach ($deadlines as $dl) { 
                            $lewat = strtotime($dl['deadline']) < time();
                            $url_n = BASE . '/dosen/nilai.php?k=' . (int) $dl['kelas_id'] . '&amp;w=' . (int) $dl['week'] . '&amp;t=' . (int) $dl['id'];
                        ?>
                            <li class="dd-dl-item">
                                <div>
                                    <a class="dd-dl-title" href="<?php echo $url_n; ?>"><?php echo e($dl['judul']); ?></a>
                                    <?php if ($lewat) { ?>
                                        <span class="dd-dl-sub is-late">
                                    <?php } else { ?>
                                        <span class="dd-dl-sub">
                                    <?php } ?>
                                        <?php echo e($dl['kode_kelas']); ?> &middot; Week <?php echo (int) $dl['week']; ?> &middot; <?php echo e(hari($dl['deadline']) . ', ' . date('H:i', strtotime($dl['deadline']))); ?>
                                    </span>
                                </div>
                                <span class="dd-count-pill"><?php echo (int) $dl['jml_kumpul'] . '/' . (int) $dl['jml_mhs']; ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php
bottom();
?>