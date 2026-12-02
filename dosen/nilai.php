<?php
require '../config.php';
need('dosen');
require '../includes/layout.php';

$conn     = db();
$id_dosen = (int) $_SESSION['u']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    
    $tid     = (int) ($_POST['t'] ?? 0);
    $mid     = (int) ($_POST['m'] ?? 0);
    $k_back  = (int) ($_POST['k'] ?? 0);
    $w_back  = (int) ($_POST['w'] ?? 0);
    $nilai   = trim($_POST['nilai'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    $stmt_cek = mysqli_prepare($conn, "SELECT id, kelas_id, week FROM lms_dosen.tugas WHERE id = ? AND dosen_id = ?");
    mysqli_stmt_bind_param($stmt_cek, 'ii', $tid, $id_dosen);
    mysqli_stmt_execute($stmt_cek);
    $res_cek = mysqli_stmt_get_result($stmt_cek);
    $cek_t = mysqli_fetch_assoc($res_cek);
    mysqli_stmt_close($stmt_cek);

    if (!$cek_t || $mid <= 0) {
        flash('Data tugas atau mahasiswa tidak valid.');
        go('dosen/nilai.php');
    }

    $nilaiKosong     = ($nilai === '');
    $nilaiBukanAngka = !is_numeric($nilai);
    $nilaiKurang     = ((float) $nilai < 0);
    $nilaiLebih      = ((float) $nilai > 100);

    if ($nilaiKosong || $nilaiBukanAngka || $nilaiKurang || $nilaiLebih) {
        flash('Nilai harus berupa angka antara 0 sampai 100.');
    } else {
        $stmt_nilai = mysqli_prepare($conn, "INSERT INTO lms_dosen.nilai(tugas_id, mhs_id, nilai, catatan) VALUES(?, ?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), catatan = VALUES(catatan)");
        mysqli_stmt_bind_param($stmt_nilai, 'iids', $tid, $mid, $nilai, $catatan);
        mysqli_stmt_execute($stmt_nilai);
        mysqli_stmt_close($stmt_nilai);
        
        flash('Nilai berhasil disimpan.');
    }

    if ($k_back > 0) {
        $k_go = $k_back;
    } else {
        $k_go = (int) $cek_t['kelas_id'];
    }

    if ($w_back > 0) {
        $w_go = $w_back;
    } else {
        $w_go = (int) $cek_t['week'];
    }

    go('dosen/nilai.php?k=' . $k_go . '&w=' . $w_go . '&t=' . $tid);
}

$daftar_kelas = [];
$stmt_kelas = mysqli_prepare($conn, "SELECT id, kode, nama, tahun_ajaran, jml_week FROM lms_admin.kelas WHERE dosen_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt_kelas, 'i', $id_dosen);
mysqli_stmt_execute($stmt_kelas);
$res_kelas = mysqli_stmt_get_result($stmt_kelas);
while ($row = mysqli_fetch_assoc($res_kelas)) {
    $daftar_kelas[] = $row;
}
mysqli_stmt_close($stmt_kelas);

$id_kelas = isset($_GET['k']) ? (int) $_GET['k'] : 0;
$week     = isset($_GET['w']) ? (int) $_GET['w'] : 0;
$id_tugas = isset($_GET['t']) ? (int) $_GET['t'] : 0;

if ($id_tugas > 0 && $id_kelas === 0) {
    $stmt_init = mysqli_prepare($conn, "SELECT kelas_id, week FROM lms_dosen.tugas WHERE id = ? AND dosen_id = ?");
    mysqli_stmt_bind_param($stmt_init, 'ii', $id_tugas, $id_dosen);
    mysqli_stmt_execute($stmt_init);
    $res_init = mysqli_stmt_get_result($stmt_init);
    $t_init = mysqli_fetch_assoc($res_init);
    mysqli_stmt_close($stmt_init);

    if ($t_init) {
        $id_kelas = (int) $t_init['kelas_id'];
        $week     = (int) $t_init['week'];
    }
}

$kelas_aktif = null;
foreach ($daftar_kelas as $k) {
    if ((int) $k['id'] === $id_kelas) {
        $kelas_aktif = $k;
        break;
    }
}

$n_kelas = count($daftar_kelas);

if (!$kelas_aktif && $n_kelas > 0) {
    $kelas_aktif = $daftar_kelas[0];
    $id_kelas    = (int) $kelas_aktif['id'];
}

if ($kelas_aktif) {
    $jml_week = max(1, (int) ($kelas_aktif['jml_week'] ?? 1));
} else {
    $jml_week = 1;
}

$tugas_per_week = [];

if ($kelas_aktif) {
    $stmt_w = mysqli_prepare($conn, "SELECT week, COUNT(*) AS jml FROM lms_dosen.tugas WHERE kelas_id = ? AND dosen_id = ? GROUP BY week");
    mysqli_stmt_bind_param($stmt_w, 'ii', $id_kelas, $id_dosen);
    mysqli_stmt_execute($stmt_w);
    $res_w = mysqli_stmt_get_result($stmt_w);
    
    while ($row = mysqli_fetch_assoc($res_w)) {
        $tugas_per_week[(int) $row['week']] = (int) $row['jml'];
    }
    mysqli_stmt_close($stmt_w);
}

if ($week <= 0 || $week > $jml_week) {
    $week = 1;
    if (!empty($tugas_per_week)) {
        $weeks_ada = array_keys($tugas_per_week);
        sort($weeks_ada);
        $week = (int) $weeks_ada[0];
    }
}

$daftar_tugas = [];
if ($kelas_aktif) {
    $stmt_tgs = mysqli_prepare($conn, "SELECT id, judul, deadline FROM lms_dosen.tugas WHERE kelas_id = ? AND dosen_id = ? AND week = ? ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt_tgs, 'iii', $id_kelas, $id_dosen, $week);
    mysqli_stmt_execute($stmt_tgs);
    $res_tgs = mysqli_stmt_get_result($stmt_tgs);
    
    while ($row = mysqli_fetch_assoc($res_tgs)) {
        $daftar_tugas[] = $row;
    }
    mysqli_stmt_close($stmt_tgs);
}

$tugas_aktif = null;
foreach ($daftar_tugas as $t) {
    if ((int) $t['id'] === $id_tugas) {
        $tugas_aktif = $t;
        break;
    }
}

$n_tugas = count($daftar_tugas);

if (!$tugas_aktif && $n_tugas > 0) {
    $tugas_aktif = $daftar_tugas[0];
    $id_tugas    = (int) $tugas_aktif['id'];
} elseif (!$tugas_aktif) {
    $id_tugas = 0;
}

$daftar_mhs = [];
if ($kelas_aktif && $tugas_aktif) {
    $stmt_mhs = mysqli_prepare($conn, "SELECT m.id, m.npm, m.nama, p.file AS file_kumpul, p.waktu AS waktu_kumpul, p.catatan AS catatan_mhs, n.nilai, n.catatan AS catatan_dosen FROM lms_admin.kelas_mhs km JOIN lms_mahasiswa.mahasiswa m ON m.id = km.mhs_id LEFT JOIN lms_mahasiswa.pengumpulan p ON p.tugas_id = ? AND p.mhs_id = m.id LEFT JOIN lms_dosen.nilai n ON n.tugas_id = ? AND n.mhs_id = m.id WHERE km.kelas_id = ? ORDER BY m.npm ASC");
    mysqli_stmt_bind_param($stmt_mhs, 'iii', $id_tugas, $id_tugas, $id_kelas);
    mysqli_stmt_execute($stmt_mhs);
    $res_mhs = mysqli_stmt_get_result($stmt_mhs);
    
    while ($row = mysqli_fetch_assoc($res_mhs)) {
        $daftar_mhs[] = $row;
    }
    mysqli_stmt_close($stmt_mhs);
}

top('Penilaian', 'dosen/nilai.php', false, ['nilai.css']);

if (!$kelas_aktif) {
    echo '<div class="nl-wrap"><div class="nl-panel">Belum ada kelas yang diampu.</div></div>';
    bottom();
    exit;
}
?>

<div class="nl-wrap">
    <div class="nl-top">
        <h1>Penilaian</h1>
    </div>

    <div class="nl-panel">
        <div class="nl-filter-grid">
            <div class="nl-field">
                <form method="get" action="nilai.php">
                    <label>Pilih Kelas</label>
                    <select name="k" onchange="this.form.submit()">
                        <?php foreach ($daftar_kelas as $k) { ?>
                            <?php
                            if ((int) $k['id'] === $id_kelas) {
                                $sel = ' selected="selected"';
                            } else {
                                $sel = '';
                            }
                            ?>
                            <option value="<?php echo (int) $k['id']; ?>"<?php echo $sel; ?>><?php echo e($k['nama'] . ' (' . $k['kode'] . ' - ' . $k['tahun_ajaran'] . ')'); ?></option>
                        <?php } ?>
                    </select>
                </form>
            </div>

            <div class="nl-field">
                <form method="get" action="nilai.php">
                    <input type="hidden" name="k" value="<?php echo $id_kelas; ?>" />
                    <label>Pilih Week</label>
                    <select name="w" onchange="this.form.submit()">
                        <?php for ($w_i = 1; $w_i <= $jml_week; $w_i++) { ?>
                            <?php
                            if (isset($tugas_per_week[$w_i])) {
                                $jml_t = $tugas_per_week[$w_i];
                            } else {
                                $jml_t = 0;
                            }
                            
                            if ($w_i === $week) {
                                $sel = ' selected="selected"';
                            } else {
                                $sel = '';
                            }
                            
                            if ($jml_t > 0) {
                                $info = ' (' . $jml_t . ' tugas)';
                            } else {
                                $info = '';
                            }
                            ?>
                            <option value="<?php echo $w_i; ?>"<?php echo $sel; ?>>Week <?php echo $w_i . $info; ?></option>
                        <?php } ?>
                    </select>
                </form>
            </div>

            <div class="nl-field">
                <form method="get" action="nilai.php">
                    <input type="hidden" name="k" value="<?php echo $id_kelas; ?>" />
                    <input type="hidden" name="w" value="<?php echo $week; ?>" />
                    <label>Pilih Tugas (Week <?php echo $week; ?>)</label>
                    <select name="t" onchange="this.form.submit()">
                        <?php if ($n_tugas === 0) { ?>
                            <option value="0">-- Tidak ada tugas di Week <?php echo $week; ?> --</option>
                        <?php } else { ?>
                            <?php foreach ($daftar_tugas as $t) { ?>
                                <?php
                                if ((int) $t['id'] === $id_tugas) {
                                    $sel = ' selected="selected"';
                                } else {
                                    $sel = '';
                                }
                                ?>
                                <option value="<?php echo (int) $t['id']; ?>"<?php echo $sel; ?>><?php echo e($t['judul']); ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </form>
            </div>
        </div>
    </div>

    <?php if (!$tugas_aktif) { ?>
        <div class="nl-panel">
            <p style="margin:0; color:#6b7280;">Belum ada tugas pada <b><?php echo e($kelas_aktif['nama']); ?></b> &mdash; <b>Week <?php echo $week; ?></b>.</p>
        </div>
    <?php } else { ?>
        <div class="nl-panel">
            <div class="nl-task-info">
                <strong><?php echo e($tugas_aktif['judul']); ?></strong> &mdash; <?php echo e($kelas_aktif['nama']); ?> &middot; Week <?php echo $week; ?> &middot; Deadline: <?php echo e($tugas_aktif['deadline']); ?>
            </div>

            <?php if (empty($daftar_mhs)) { ?>
                <p style="margin:0; color:#6b7280;">Belum ada mahasiswa yang terdaftar di kelas ini.</p>
            <?php } else { ?>
                <table class="nl-table">
                    <thead>
                        <tr>
                            <th>NPM</th>
                            <th>Nama</th>
                            <th>Pengumpulan</th>
                            <th>Nilai & Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar_mhs as $m) { ?>
                            <tr>
                                <td><?php echo e($m['npm']); ?></td>
                                <td><?php echo e($m['nama']); ?></td>
                                <td>
                                    <?php if (!empty($m['file_kumpul'])) { ?>
                                        <a class="nl-btn" style="padding:4px 8px; font-size:11px;" href="<?php echo BASE . '/uploads/' . e($m['file_kumpul']); ?>" target="_blank">Unduh</a>
                                        <small style="display:block; color:#6b7280; margin-top:4px;"><?php echo e($m['waktu_kumpul']); ?></small>
                                    <?php } else { ?>
                                        <span class="nl-tag-belum">Belum</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <form method="post" action="nilai.php" class="nl-aksi">
                                        <?php echo csrf(); ?>
                                        <input type="hidden" name="k" value="<?php echo $id_kelas; ?>" />
                                        <input type="hidden" name="w" value="<?php echo $week; ?>" />
                                        <input type="hidden" name="t" value="<?php echo $id_tugas; ?>" />
                                        <input type="hidden" name="m" value="<?php echo (int) $m['id']; ?>" />
                                        <input type="number" name="nilai" min="0" max="100" step="0.01" value="<?php echo e($m['nilai'] ?? ''); ?>" class="nl-input-nilai" placeholder="0-100" />
                                        <input type="text" name="catatan" value="<?php echo e($m['catatan_dosen'] ?? ''); ?>" placeholder="Catatan" class="nl-input-catatan" />
                                        <button type="submit" class="nl-btn">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php
bottom();
?>