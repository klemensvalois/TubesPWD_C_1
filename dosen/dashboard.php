<?php
require '../config.php';
need('dosen');
require '../includes/layout.php';

$id_dosen = (int) $_SESSION['u']['id'];
$nama_dsn = $_SESSION['u']['nama'];

// Pastikan tabel materi_selesai tersedia agar query progres baca selalu aman
q("CREATE TABLE IF NOT EXISTS lms_mahasiswa.materi_selesai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mhs_id INT NOT NULL,
    waktu DATETIME NOT NULL,
    UNIQUE KEY uq_materi_mhs (materi_id, mhs_id)
)");

// 1. Data ringkasan per kelas yang diampu dosen
$kelas_list = q("SELECT k.id, k.kode, k.nama, k.tahun_ajaran, k.jml_week,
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
                 ORDER BY k.id DESC", [$id_dosen])->fetchAll();

// 2. Total mahasiswa unik lintas kelas yang diampu
$total_mhs_unik = (int) q("SELECT COUNT(DISTINCT km.mhs_id) AS c
                           FROM lms_admin.kelas_mhs km
                           JOIN lms_admin.kelas k ON k.id = km.kelas_id
                           WHERE k.dosen_id = ?", [$id_dosen])->fetch()['c'];

// 3. Perpanjangan deadline yang masih aktif
$total_ext_aktif = (int) q("SELECT COUNT(*) AS c
                            FROM lms_dosen.perpanjangan p
                            JOIN lms_dosen.tugas t ON t.id = p.tugas_id
                            WHERE t.dosen_id = ? AND p.deadline_baru >= NOW()", [$id_dosen])->fetch()['c'];

// 4. Rekap seluruh pengumpulan tugas & status penilaian
$kumpul_rows = q("SELECT p.id, p.waktu, t.deadline, n.nilai,
                         COALESCE((SELECT MAX(pr.deadline_baru)
                                   FROM lms_dosen.perpanjangan pr
                                   WHERE pr.tugas_id = t.id AND pr.mhs_id = p.mhs_id), t.deadline) AS dl_efektif
                  FROM lms_mahasiswa.pengumpulan p
                  JOIN lms_dosen.tugas t ON t.id = p.tugas_id
                  LEFT JOIN lms_dosen.nilai n ON n.tugas_id = p.tugas_id AND n.mhs_id = p.mhs_id
                  WHERE t.dosen_id = ?", [$id_dosen])->fetchAll();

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

$persen_dinilai = ($total_kumpul > 0) ? round(($sudah_dinilai / $total_kumpul) * 100) : 0;
$persen_belum   = ($total_kumpul > 0) ? (100 - $persen_dinilai) : 0;

// Hitung total materi, tugas, target pengumpulan, serta kelas dengan rata-rata terbaik
$total_kelas    = count($kelas_list);
$total_materi   = 0;
$total_tugas    = 0;
$target_kumpul  = 0;
$sem_aktif      = ($total_kelas > 0) ? $kelas_list[0]['tahun_ajaran'] : date('Y');
$mk_tertinggi   = '-';
$nilai_max_mk   = -1;

foreach ($kelas_list as $kl) {
    $total_materi  += (int) $kl['jml_materi'];
    $total_tugas   += (int) $kl['jml_tugas'];
    $target_kumpul += ((int) $kl['jml_mhs'] * (int) $kl['jml_tugas']);
    if ($kl['rata_nilai'] !== null && (float) $kl['rata_nilai'] > $nilai_max_mk) {
        $nilai_max_mk = (float) $kl['rata_nilai'];
        $mk_tertinggi = $kl['kode'] . ' (' . number_format($nilai_max_mk, 1) . ')';
    }
}

$rasio_kumpul = ($target_kumpul > 0) ? min(100, round(($total_kumpul / $target_kumpul) * 100)) : 0;
$rata_umum    = ($sudah_dinilai > 0) ? number_format($sum_semua / $sudah_dinilai, 1) : '-';

// 5. Antrean Koreksi Cepat (5 pengumpulan terbaru yang belum dinilai)
$antrean = q("SELECT p.tugas_id, p.waktu, m.nama AS nama_mhs, m.npm,
                     t.judul AS judul_tugas, t.kelas_id, t.week, k.kode AS kode_kelas
              FROM lms_mahasiswa.pengumpulan p
              JOIN lms_dosen.tugas t ON t.id = p.tugas_id
              JOIN lms_admin.kelas k ON k.id = t.kelas_id
              JOIN lms_mahasiswa.mahasiswa m ON m.id = p.mhs_id
              LEFT JOIN lms_dosen.nilai n ON n.tugas_id = p.tugas_id AND n.mhs_id = p.mhs_id
              WHERE t.dosen_id = ? AND n.nilai IS NULL
              ORDER BY p.waktu DESC
              LIMIT 5", [$id_dosen])->fetchAll();

// 6. Deadline tugas terdekat (5 tugas mendatang / terbaru)
$deadlines = q("SELECT t.id, t.kelas_id, t.week, t.judul, t.deadline, k.kode AS kode_kelas, k.nama AS nama_kelas,
                       (SELECT COUNT(*) FROM lms_mahasiswa.pengumpulan p WHERE p.tugas_id = t.id) AS jml_kumpul,
                       (SELECT COUNT(*) FROM lms_admin.kelas_mhs km WHERE km.kelas_id = t.kelas_id) AS jml_mhs
                FROM lms_dosen.tugas t
                JOIN lms_admin.kelas k ON k.id = t.kelas_id
                WHERE t.dosen_id = ?
                ORDER BY (t.deadline >= NOW()) DESC, t.deadline ASC
                LIMIT 5", [$id_dosen])->fetchAll();

$warna_badge = ['ic-amber', 'ic-blue', 'ic-pink', 'ic-purple', 'ic-green'];

top('Dashboard Dosen', 'dosen/dashboard.php', false, ['dosen-dashboard.css']);
?>

<div class="dd-head">
    <div>
        <h1>Ringkasan Pengajaran</h1>
        <p class="dd-head-sub">Selamat datang, <?php echo e($nama_dsn); ?> &middot; Pantau progres kelas dan antrean koreksi dalam satu layar.</p>
    </div>
    <div class="dd-sem-badge">
        <small>Tahun Ajaran Aktif</small>
        <?php echo e($sem_aktif); ?>
    </div>
</div>

<!-- BARIS 1: 3 KARTU ANALITIK UTAMA -->
<div class="dd-grid-3">

    <!-- Kartu 1: Total Mahasiswa & Rincian Kelas -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Mahasiswa Diampu</h2>
                <p class="dd-card-sub">Aktif pada <?php echo $total_kelas; ?> kelas semester ini</p>
            </div>
            <a class="dd-link" href="<?php echo BASE; ?>/dosen/kelas.php">Kelola &rsaquo;</a>
        </div>

        <div class="dd-big-num">
            <strong><?php echo $total_mhs_unik; ?></strong>
            <span>Mahasiswa Terdaftar</span>
        </div>

        <div class="dd-mini-grid">
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-blue">&#9635;</span>
                <div class="dd-mini-meta"><small>Kelas</small><strong><?php echo $total_kelas; ?></strong></div>
            </div>
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-pink">&#9780;</span>
                <div class="dd-mini-meta"><small>Materi</small><strong><?php echo $total_materi; ?></strong></div>
            </div>
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-amber">&#9998;</span>
                <div class="dd-mini-meta"><small>Tugas</small><strong><?php echo $total_tugas; ?></strong></div>
            </div>
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-purple">&#9201;</span>
                <div class="dd-mini-meta"><small>Perpanjangan</small><strong><?php echo $total_ext_aktif; ?></strong></div>
            </div>
        </div>
    </div>

    <!-- Kartu 2: Donut Chart Status Penilaian -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Status Penilaian</h2>
                <p class="dd-card-sub">Perbandingan tugas dikoreksi</p>
            </div>
            <a class="dd-link" href="<?php echo BASE; ?>/dosen/nilai.php">Nilai &rsaquo;</a>
        </div>

        <div class="dd-donut-wrap">
            <span class="dd-pct-tag"><?php echo $persen_belum; ?>%</span>
            <?php
            $bg_donut = ($total_kumpul > 0)
                ? 'conic-gradient(#ef5b7d 0% ' . $persen_dinilai . '%, #4f8ef7 ' . $persen_dinilai . '% 100%)'
                : 'conic-gradient(#e2e8f0 0% 100%)';
            ?>
            <div class="dd-donut" style="background: <?php echo $bg_donut; ?>;">
                <div class="dd-donut-hole">
                    <strong><?php echo $total_kumpul; ?></strong>
                    <small>Terkumpul</small>
                </div>
            </div>
            <span class="dd-pct-tag"><?php echo $persen_dinilai; ?>%</span>
        </div>

        <div class="dd-legend-2">
            <div>
                <strong><?php echo $belum_dinilai; ?></strong>
                <small><span class="dd-dot" style="background:#4f8ef7;"></span>Belum Dinilai</small>
            </div>
            <div>
                <strong><?php echo $sudah_dinilai; ?></strong>
                <small><span class="dd-dot" style="background:#ef5b7d;"></span>Sudah Dinilai</small>
            </div>
        </div>
    </div>

    <!-- Kartu 3: Progress Ring Rasio Pengumpulan -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Rasio Pengumpulan</h2>
                <p class="dd-card-sub">Total kumpul vs target seluruh tugas</p>
            </div>
        </div>

        <div class="dd-ring-row">
            <div class="dd-ring" style="background: conic-gradient(#ef5b7d 0% <?php echo $rasio_kumpul; ?>%, #eef1f6 <?php echo $rasio_kumpul; ?>% 100%);">
                <div class="dd-ring-in"><?php echo $rasio_kumpul; ?>%</div>
            </div>
            <div class="dd-ring-info">
                <p><strong><?php echo $total_kumpul; ?></strong> dari <strong><?php echo $target_kumpul; ?></strong> slot tugas telah dikumpulkan oleh mahasiswa.</p>
                <a class="dd-link" href="<?php echo BASE; ?>/dosen/nilai.php">Lihat Detail Penilaian &rsaquo;</a>
            </div>
        </div>

        <div class="dd-mini-grid">
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-green">&#10003;</span>
                <div class="dd-mini-meta"><small>Tepat Waktu</small><strong><?php echo $tepat_waktu; ?></strong></div>
            </div>
            <div class="dd-mini-item">
                <span class="dd-mini-ic ic-pink">!</span>
                <div class="dd-mini-meta"><small>Terlambat</small><strong><?php echo $terlambat; ?></strong></div>
            </div>
        </div>
    </div>

</div>

<!-- BARIS 2: GRAFIK BATANG NILAI + ANTREAN KOREKSI -->
<div class="dd-grid-2">

    <!-- Kartu 4: Bar Chart Rata-rata Nilai per Mata Kuliah -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Rata-rata Nilai per Mata Kuliah</h2>
                <p class="dd-card-sub">Arahkan kursor pada batang grafik untuk detail kelas</p>
            </div>
            <a class="dd-link" href="<?php echo BASE; ?>/dosen/nilai.php">Rekap Nilai &rsaquo;</a>
        </div>

        <?php if ($total_kelas === 0) { ?>
            <p class="mut">Belum ada kelas yang diampu.</p>
        <?php } else { ?>
            <div class="dd-barchart">
                <div class="dd-yaxis">
                    <span>100</span>
                    <span>75</span>
                    <span>50</span>
                    <span>25</span>
                    <span>0</span>
                </div>
                <?php foreach ($kelas_list as $kl) {
                    $rata  = ($kl['rata_nilai'] !== null) ? round((float) $kl['rata_nilai'], 1) : 0;
                    $t_bar = max(3, min(100, round($rata)));
                    $lbl_v = ($kl['rata_nilai'] !== null) ? number_format($rata, 1) : '-';
                ?>
                    <div class="dd-bar-col">
                        <span class="dd-bar-val"><?php echo $lbl_v; ?></span>
                        <div class="dd-bar-fill" style="height: <?php echo $t_bar; ?>%;">
                            <div class="dd-tooltip">
                                <strong><?php echo e($kl['nama']); ?></strong><br />
                                Rata-rata: <?php echo $lbl_v; ?> / 100<br />
                                Dinilai: <?php echo (int) $kl['jml_nilai_kelas']; ?> tugas
                            </div>
                        </div>
                        <span class="dd-bar-lbl" title="<?php echo e($kl['nama']); ?>"><?php echo e($kl['kode']); ?></span>
                    </div>
                <?php } ?>
            </div>

            <div class="dd-summary-2">
                <div class="dd-sum-box">
                    <span class="dd-mini-ic ic-blue">&#9733;</span>
                    <div>
                        <small>Rata-rata Keseluruhan</small>
                        <strong><?php echo $rata_umum; ?> / 100</strong>
                    </div>
                </div>
                <div class="dd-sum-box">
                    <span class="dd-mini-ic ic-pink">&#9650;</span>
                    <div>
                        <small>Kelas Tertinggi</small>
                        <strong><?php echo e($mk_tertinggi); ?></strong>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>

    <!-- Kartu 5: Antrean Koreksi Cepat -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Antrean Koreksi Cepat</h2>
                <p class="dd-card-sub"><?php echo $belum_dinilai; ?> pengumpulan menunggu nilai</p>
            </div>
            <a class="dd-link" href="<?php echo BASE; ?>/dosen/nilai.php">Semua &rsaquo;</a>
        </div>

        <?php if (count($antrean) === 0) { ?>
            <div style="text-align:center;padding:30px 10px;">
                <span class="dd-mini-ic ic-green" style="width:44px;height:44px;font-size:20px;margin-bottom:8px;">&#10003;</span>
                <p style="margin:6px 0 0;font-weight:600;color:#1e293b;">Semua tugas sudah dinilai!</p>
                <p class="dd-card-sub">Tidak ada antrean pengumpulan baru saat ini.</p>
            </div>
        <?php } else { ?>
            <ul class="dd-list">
                <?php
                for ($i = 0; $i < count($antrean); $i++) {
                    $a   = $antrean[$i];
                    $ic  = $warna_badge[$i % count($warna_badge)];
                    $url = BASE . '/dosen/nilai.php?k=' . (int) $a['kelas_id'] . '&amp;w=' . (int) $a['week'] . '&amp;t=' . (int) $a['tugas_id'];
                ?>
                    <li class="dd-list-item">
                        <div class="dd-list-left">
                            <span class="dd-mini-ic <?php echo $ic; ?>"><?php echo e(ini($a['nama_mhs'])); ?></span>
                            <div class="dd-list-text">
                                <strong><?php echo e($a['nama_mhs']); ?></strong>
                                <small><?php echo e($a['kode_kelas']); ?> &middot; <?php echo e($a['judul_tugas']); ?></small>
                            </div>
                        </div>
                        <a class="dd-btn-sm" href="<?php echo $url; ?>">Nilai</a>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>

</div>

<!-- BARIS 3: PROGRES BACA MATERI + DEADLINE TERDEKAT -->
<div class="dd-grid-2-eq">

    <!-- Kartu 6: Progres Baca Materi per Kelas -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Progres Baca Materi per Kelas</h2>
                <p class="dd-card-sub">Persentase mahasiswa yang menandai materi selesai</p>
            </div>
        </div>

        <?php if ($total_kelas === 0) { ?>
            <p class="mut">Belum ada kelas untuk ditampilkan.</p>
        <?php } else {
            for ($i = 0; $i < count($kelas_list); $i++) {
                $kl     = $kelas_list[$i];
                $target = (int) $kl['jml_mhs'] * (int) $kl['jml_materi'];
                $pct    = ($target > 0) ? min(100, round(((int) $kl['jml_baca'] / $target) * 100)) : 0;
                $barCls = ($i % 2 === 1) ? 'dd-prog-bar is-blue' : 'dd-prog-bar';
        ?>
            <div class="dd-prog-item">
                <div class="dd-prog-head">
                    <a href="<?php echo BASE . '/dosen/kelas.php?id=' . (int) $kl['id']; ?>">
                        <?php echo e($kl['nama']); ?> <small class="mut">(<?php echo e($kl['kode']); ?>)</small>
                    </a>
                    <span><?php echo $pct; ?>%</span>
                </div>
                <div class="dd-prog-track">
                    <div class="<?php echo $barCls; ?>" style="width: <?php echo $pct; ?>%;"></div>
                </div>
            </div>
        <?php }
        } ?>
    </div>

    <!-- Kartu 7: Monitor Deadline Tugas -->
    <div class="dd-card">
        <div class="dd-card-top">
            <div>
                <h2 class="dd-card-title">Deadline Tugas Terbaru</h2>
                <p class="dd-card-sub">Pantau ketercapaian pengumpulan tiap tugas</p>
            </div>
            <a class="dd-link" href="<?php echo BASE; ?>/dosen/kelas.php">Kelola Week &rsaquo;</a>
        </div>

        <?php if (count($deadlines) === 0) { ?>
            <p class="mut">Belum ada tugas yang dibuat.</p>
        <?php } else { ?>
            <ul class="dd-list">
                <?php
                for ($i = 0; $i < count($deadlines); $i++) {
                    $dl    = $deadlines[$i];
                    $lewat = strtotime($dl['deadline']) < time();
                    $ic    = $lewat ? 'ic-pink' : 'ic-blue';
                    $url_n = BASE . '/dosen/nilai.php?k=' . (int) $dl['kelas_id'] . '&amp;w=' . (int) $dl['week'] . '&amp;t=' . (int) $dl['id'];
                ?>
                    <li class="dd-list-item">
                        <div class="dd-list-left">
                            <span class="dd-mini-ic <?php echo $ic; ?>">W<?php echo (int) $dl['week']; ?></span>
                            <div class="dd-list-text">
                                <strong><?php echo e($dl['judul']); ?></strong>
                                <small><?php echo e($dl['kode_kelas']); ?> &middot; <?php echo e(hari($dl['deadline']) . ', ' . date('H:i', strtotime($dl['deadline']))); ?></small>
                            </div>
                        </div>
                        <a class="dd-link" href="<?php echo $url_n; ?>"><?php echo (int) $dl['jml_kumpul'] . '/' . (int) $dl['jml_mhs']; ?> &rsaquo;</a>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>

</div>

<?php
bottom();
?>