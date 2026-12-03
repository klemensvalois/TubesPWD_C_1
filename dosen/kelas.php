<?php
require '../config.php';
need('dosen');
require '../includes/layout.php';

$conn     = db();
$id_dosen = $_SESSION['u']['id'];
$id_kelas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt_kls = mysqli_prepare($conn, "SELECT * FROM lms_admin.kelas WHERE id = ? AND dosen_id = ?");
mysqli_stmt_bind_param($stmt_kls, 'ii', $id_kelas, $id_dosen);
mysqli_stmt_execute($stmt_kls);
$res_kls = mysqli_stmt_get_result($stmt_kls);
$kelas = mysqli_fetch_assoc($res_kls);
mysqli_stmt_close($stmt_kls);

if (!$kelas) {
    $stmt_kls2 = mysqli_prepare($conn, "SELECT * FROM lms_admin.kelas WHERE dosen_id = ? ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_kls2, 'i', $id_dosen);
    mysqli_stmt_execute($stmt_kls2);
    $res_kls2 = mysqli_stmt_get_result($stmt_kls2);
    $kelas = mysqli_fetch_assoc($res_kls2);
    mysqli_stmt_close($stmt_kls2);

    if ($kelas) {
        $id_kelas = (int) $kelas['id'];
    } else {
        $id_kelas = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kelas) {
    chk();
    $aksi    = $_POST['a'] ?? '';
    $week    = max(1, (int) ($_POST['week'] ?? 1));
    $jml_now = max(1, (int) ($kelas['jml_week'] ?? 1));
    $dir     = dirname(__DIR__) . '/uploads/materi';
    $dir_tgs = dirname(__DIR__) . '/uploads/tugas';

    $boleh = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md',
        'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv', 'json', 'xml', 'sql',
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'drawio',
        'mp4', 'webm', 'mkv', 'mp3', 'wav', 'm4a',
        'zip', 'rar', '7z', 'tar', 'gz',
        'c', 'cpp', 'h', 'py', 'java', 'css', 'pkt', 'psd', 'ai', 'fig'
    ];

    if ($aksi === 'addweek') {
        $stmt = mysqli_prepare($conn, "UPDATE lms_admin.kelas SET jml_week = jml_week + 1 WHERE id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Week baru ditambahkan.');
    } elseif ($aksi === 'delweek') {
        if ($jml_now <= 1) {
            flash('Minimal harus ada 1 week.');
        } else {
            $stmt_m = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM lms_dosen.materi WHERE kelas_id = ? AND dosen_id = ? AND week = ?");
            mysqli_stmt_bind_param($stmt_m, 'iii', $id_kelas, $id_dosen, $jml_now);
            mysqli_stmt_execute($stmt_m);
            $res_m = mysqli_stmt_get_result($stmt_m);
            $row_m = mysqli_fetch_assoc($res_m);
            $m_cek = $row_m['c'];
            mysqli_stmt_close($stmt_m);

            $stmt_t = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM lms_dosen.tugas WHERE kelas_id = ? AND dosen_id = ? AND week = ?");
            mysqli_stmt_bind_param($stmt_t, 'iii', $id_kelas, $id_dosen, $jml_now);
            mysqli_stmt_execute($stmt_t);
            $res_t = mysqli_stmt_get_result($stmt_t);
            $row_t = mysqli_fetch_assoc($res_t);
            $t_cek = $row_t['c'];
            mysqli_stmt_close($stmt_t);

            if ((int) $m_cek > 0 || (int) $t_cek > 0) {
                flash('Week ' . $jml_now . ' masih ada isinya.');
            } else {
                $stmt_upd = mysqli_prepare($conn, "UPDATE lms_admin.kelas SET jml_week = jml_week - 1 WHERE id = ? AND dosen_id = ?");
                mysqli_stmt_bind_param($stmt_upd, 'ii', $id_kelas, $id_dosen);
                mysqli_stmt_execute($stmt_upd);
                mysqli_stmt_close($stmt_upd);
                flash('Week ' . $jml_now . ' dihapus.');
            }
        }
    } elseif ($aksi === 'addmateri') {
        $judul = trim($_POST['judul'] ?? '');
        $isi   = trim($_POST['isi'] ?? '');
        if ($judul === '') {
            flash('Judul materi wajib diisi.');
        } else {
            $ext      = '';
            $err_file = isset($_FILES['berkas']['error']) ? (int) $_FILES['berkas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file. Pastikan ukuran tidak melebihi batas server.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                if ((int) $_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                $ext = strtolower(pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION));
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file .' . $ext . ' tidak diizinkan.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
            }

            $stmt_ins = mysqli_prepare($conn, "INSERT INTO lms_dosen.materi(kelas_id, dosen_id, week, judul, isi) VALUES(?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ins, 'iiiss', $id_kelas, $id_dosen, $week, $judul, $isi);
            mysqli_stmt_execute($stmt_ins);
            $id_baru = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_ins);

            if ($ada_file && $id_baru > 0) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                move_uploaded_file($_FILES['berkas']['tmp_name'], $dir . '/m_' . $id_baru . '.' . $ext);
            }
            flash('Materi ditambahkan ke Week ' . $week . '.');
        }
    } elseif ($aksi === 'updmateri') {
        $id_m  = (int) ($_POST['i'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $isi   = trim($_POST['isi'] ?? '');

        $stmt_cek = mysqli_prepare($conn, "SELECT id FROM lms_dosen.materi WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt_cek, 'iii', $id_m, $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $cek_m = mysqli_fetch_assoc($res_cek);
        mysqli_stmt_close($stmt_cek);

        if (!$cek_m || $judul === '') {
            flash('Data materi atau judul tidak valid.');
        } else {
            $ext      = '';
            $err_file = isset($_FILES['berkas']['error']) ? (int) $_FILES['berkas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file baru.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                if ((int) $_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                $ext = strtolower(pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION));
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file tidak diizinkan.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
            }

            $stmt_upd = mysqli_prepare($conn, "UPDATE lms_dosen.materi SET judul = ?, isi = ? WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
            mysqli_stmt_bind_param($stmt_upd, 'ssiii', $judul, $isi, $id_m, $id_kelas, $id_dosen);
            mysqli_stmt_execute($stmt_upd);
            mysqli_stmt_close($stmt_upd);

            if ($ada_file) {
                $lama = glob($dir . '/m_' . $id_m . '.*');
                if ($lama) {
                    foreach ($lama as $pathLama) {
                        if (is_file($pathLama)) {
                            unlink($pathLama);
                        }
                    }
                }
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                move_uploaded_file($_FILES['berkas']['tmp_name'], $dir . '/m_' . $id_m . '.' . $ext);
            }

            flash('Materi berhasil diperbarui.');
            go('dosen/kelas.php?id=' . $id_kelas . '&buka_m=' . $id_m);
        }
    } elseif ($aksi === 'delmateri') {
        $id_m = (int) ($_POST['i'] ?? 0);
        
        $stmt_cek = mysqli_prepare($conn, "SELECT id FROM lms_dosen.materi WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt_cek, 'iii', $id_m, $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $cek_m = mysqli_fetch_assoc($res_cek);
        mysqli_stmt_close($stmt_cek);

        if ($cek_m) {
            $lama = glob($dir . '/m_' . $id_m . '.*');
            if ($lama) {
                foreach ($lama as $pathLama) {
                    if (is_file($pathLama)) {
                        unlink($pathLama);
                    }
                }
            }
            $stmt_del = mysqli_prepare($conn, "DELETE FROM lms_dosen.materi WHERE id = ? AND dosen_id = ?");
            mysqli_stmt_bind_param($stmt_del, 'ii', $id_m, $id_dosen);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
            flash('Materi dihapus.');
        } else {
            flash('Materi tidak ditemukan.');
        }
    } elseif ($aksi === 'addtugas') {
        $judul = trim($_POST['judul'] ?? '');
        $desc  = trim($_POST['desc'] ?? '');
        $ts_dl = strtotime($_POST['dl'] ?? '');

        if ($judul === '' || !$ts_dl) {
            flash('Judul dan deadline wajib diisi.');
        } else {
            $ext      = '';
            $err_file = isset($_FILES['berkas_tugas']['error']) ? (int) $_FILES['berkas_tugas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas_tugas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file tugas.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                if ((int) $_FILES['berkas_tugas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                $ext = strtolower(pathinfo($_FILES['berkas_tugas']['name'], PATHINFO_EXTENSION));
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file tugas tidak diizinkan.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
            }

            $dl = date('Y-m-d H:i:s', $ts_dl);
            $stmt_ins = mysqli_prepare($conn, "INSERT INTO lms_dosen.tugas(kelas_id, dosen_id, week, judul, deskripsi, deadline, file_tugas) VALUES(?, ?, ?, ?, ?, ?, ?)");
            $nama_file = '';
            if ($ada_file) {
                $nama_file = 't_' . time() . '_' . rand(100,999) . '.' . $ext;
            }
            mysqli_stmt_bind_param($stmt_ins, 'iiissss', $id_kelas, $id_dosen, $week, $judul, $desc, $dl, $nama_file);
            mysqli_stmt_execute($stmt_ins);
            mysqli_stmt_close($stmt_ins);

            if ($ada_file && $nama_file !== '') {
                if (!is_dir($dir_tgs)) {
                    mkdir($dir_tgs, 0777, true);
                }
                move_uploaded_file($_FILES['berkas_tugas']['tmp_name'], $dir_tgs . '/' . $nama_file);
            }
            flash('Tugas ditambahkan ke Week ' . $week . '.');
        }
    } elseif ($aksi === 'updtugas') {
        $id_t  = (int) ($_POST['i'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $desc  = trim($_POST['desc'] ?? '');
        $ts_dl = strtotime($_POST['dl'] ?? '');

        if ($judul === '' || !$ts_dl) {
            flash('Judul dan deadline wajib diisi.');
        } else {
            $stmt_cek = mysqli_prepare($conn, "SELECT file_tugas FROM lms_dosen.tugas WHERE id = ? AND dosen_id = ?");
            mysqli_stmt_bind_param($stmt_cek, 'ii', $id_t, $id_dosen);
            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $row_cek = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($stmt_cek);

            $file_lama = $row_cek['file_tugas'] ?? '';

            $ext      = '';
            $err_file = isset($_FILES['berkas_tugas']['error']) ? (int) $_FILES['berkas_tugas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas_tugas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file baru.');
                    go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_t);
                }
                if ((int) $_FILES['berkas_tugas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_t);
                }
                $ext = strtolower(pathinfo($_FILES['berkas_tugas']['name'], PATHINFO_EXTENSION));
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file tidak diizinkan.');
                    go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_t);
                }
            }

            $dl = date('Y-m-d H:i:s', $ts_dl);
            
            if ($ada_file) {
                $nama_file = 't_' . time() . '_' . rand(100,999) . '.' . $ext;
                $stmt_upd = mysqli_prepare($conn, "UPDATE lms_dosen.tugas SET judul = ?, deskripsi = ?, deadline = ?, file_tugas = ? WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
                mysqli_stmt_bind_param($stmt_upd, 'ssssiii', $judul, $desc, $dl, $nama_file, $id_t, $id_kelas, $id_dosen);
                mysqli_stmt_execute($stmt_upd);
                mysqli_stmt_close($stmt_upd);

                if (!is_dir($dir_tgs)) {
                    mkdir($dir_tgs, 0777, true);
                }
                move_uploaded_file($_FILES['berkas_tugas']['tmp_name'], $dir_tgs . '/' . $nama_file);

                if (!empty($file_lama) && is_file($dir_tgs . '/' . $file_lama)) {
                    unlink($dir_tgs . '/' . $file_lama);
                }
            } else {
                $stmt_upd = mysqli_prepare($conn, "UPDATE lms_dosen.tugas SET judul = ?, deskripsi = ?, deadline = ? WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
                mysqli_stmt_bind_param($stmt_upd, 'sssiii', $judul, $desc, $dl, $id_t, $id_kelas, $id_dosen);
                mysqli_stmt_execute($stmt_upd);
                mysqli_stmt_close($stmt_upd);
            }

            flash('Tugas diperbarui.');
            go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_t);
        }
    } elseif ($aksi === 'deltugas') {
        $id_t = (int) ($_POST['i'] ?? 0);

        $stmt_cek = mysqli_prepare($conn, "SELECT file_tugas FROM lms_dosen.tugas WHERE id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt_cek, 'ii', $id_t, $id_dosen);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $row_cek = mysqli_fetch_assoc($res_cek);
        mysqli_stmt_close($stmt_cek);

        $file_lama = $row_cek['file_tugas'] ?? '';
        if (!empty($file_lama) && is_file($dir_tgs . '/' . $file_lama)) {
            unlink($dir_tgs . '/' . $file_lama);
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM lms_dosen.tugas WHERE id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $id_t, $id_dosen);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        flash('Tugas dihapus.');
    } elseif ($aksi === 'ext') {
        $id_tugas = (int) ($_POST['i'] ?? 0);
        $ts_dl    = strtotime($_POST['dl'] ?? '');
        $dicari   = trim($_POST['who'] ?? '');
        $alasan   = trim($_POST['alasan'] ?? '');

        $stmt_tgs = mysqli_prepare($conn, "SELECT id FROM lms_dosen.tugas WHERE id = ? AND kelas_id = ? AND dosen_id = ?");
        mysqli_stmt_bind_param($stmt_tgs, 'iii', $id_tugas, $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt_tgs);
        $res_tgs = mysqli_stmt_get_result($stmt_tgs);
        $tugas = mysqli_fetch_assoc($res_tgs);
        mysqli_stmt_close($stmt_tgs);

        if (!$tugas || !$ts_dl || $dicari === '') {
            flash('Data perpanjangan tidak valid.');
        } else {
            $stmt_mhs = mysqli_prepare($conn, "SELECT m.id FROM lms_mahasiswa.mahasiswa m JOIN lms_admin.kelas_mhs km ON km.mhs_id = m.id WHERE km.kelas_id = ? AND (m.npm = ? OR m.email = ?)");
            mysqli_stmt_bind_param($stmt_mhs, 'iss', $id_kelas, $dicari, $dicari);
            mysqli_stmt_execute($stmt_mhs);
            $res_mhs = mysqli_stmt_get_result($stmt_mhs);
            $mhs = mysqli_fetch_assoc($res_mhs);
            mysqli_stmt_close($stmt_mhs);

            if (!$mhs) {
                flash('Mahasiswa tidak ditemukan atau tidak terdaftar di kelas ini.');
            } else {
                $dl = date('Y-m-d H:i:s', $ts_dl);
                $stmt_ins = mysqli_prepare($conn, "INSERT INTO lms_dosen.perpanjangan(tugas_id, mhs_id, deadline_baru, alasan) VALUES(?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_ins, 'iiss', $id_tugas, $mhs['id'], $dl, $alasan);
                mysqli_stmt_execute($stmt_ins);
                mysqli_stmt_close($stmt_ins);
                flash('Waktu tambahan berhasil diberikan.');
            }
        }
        go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_tugas);
    } elseif ($aksi === 'delext') {
        $id_ext = (int) ($_POST['i'] ?? 0);
        
        $stmt_ext = mysqli_prepare($conn, "SELECT p.tugas_id FROM lms_dosen.perpanjangan p JOIN lms_dosen.tugas t ON t.id = p.tugas_id WHERE p.id = ? AND t.kelas_id = ? AND t.dosen_id = ?");
        mysqli_stmt_bind_param($stmt_ext, 'iii', $id_ext, $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt_ext);
        $res_ext = mysqli_stmt_get_result($stmt_ext);
        $row_ext = mysqli_fetch_assoc($res_ext);
        mysqli_stmt_close($stmt_ext);

        $stmt_del = mysqli_prepare($conn, "DELETE p FROM lms_dosen.perpanjangan p JOIN lms_dosen.tugas t ON t.id = p.tugas_id WHERE p.id = ? AND t.kelas_id = ? AND t.dosen_id = ?");
        mysqli_stmt_bind_param($stmt_del, 'iii', $id_ext, $id_kelas, $id_dosen);
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);

        flash('Waktu tambahan dicabut.');
        
        if ($row_ext) {
            $t_back = (int) $row_ext['tugas_id'];
        } else {
            $t_back = 0;
        }
        
        go('dosen/kelas.php?id=' . $id_kelas . ($t_back > 0 ? ('&buka_t=' . $t_back) : ''));
    }
    go('dosen/kelas.php?id=' . $id_kelas);
}

top('Kelas', 'dosen/kelas.php', false, ['kelas.css']);

if (!$kelas) {
    echo '<div class="kls-wrap"><div class="kls-panel"><div class="kls-panel-body">Belum ada kelas yang diampu.</div></div></div>';
    bottom();
    exit;
}

$jml_week = max(1, (int) ($kelas['jml_week'] ?? 1));
$add_m    = isset($_GET['add_m']) ? (int) $_GET['add_m'] : 0;
$add_t    = isset($_GET['add_t']) ? (int) $_GET['add_t'] : 0;
$edit_m   = isset($_GET['edit_m']) ? (int) $_GET['edit_m'] : 0;
$edit_t   = isset($_GET['edit_t']) ? (int) $_GET['edit_t'] : 0;
$ext_t    = isset($_GET['ext_t']) ? (int) $_GET['ext_t'] : 0;
$buka_m   = isset($_GET['buka_m']) ? (int) $_GET['buka_m'] : 0;
$buka_t   = isset($_GET['buka_t']) ? (int) $_GET['buka_t'] : 0;

if ($edit_m > 0 && $buka_m === 0) {
    $buka_m = $edit_m;
}
if (($edit_t > 0 || $ext_t > 0) && $buka_t === 0) {
    $buka_t = ($edit_t > 0) ? $edit_t : $ext_t;
}

$materi = [];
$stmt_mat = mysqli_prepare($conn, "SELECT * FROM lms_dosen.materi WHERE kelas_id = ? AND dosen_id = ? ORDER BY id ASC");
mysqli_stmt_bind_param($stmt_mat, 'ii', $id_kelas, $id_dosen);
mysqli_stmt_execute($stmt_mat);
$res_mat = mysqli_stmt_get_result($stmt_mat);
while ($row = mysqli_fetch_assoc($res_mat)) {
    $materi[] = $row;
}
mysqli_stmt_close($stmt_mat);

$tugas = [];
$stmt_tgs = mysqli_prepare($conn, "SELECT * FROM lms_dosen.tugas WHERE kelas_id = ? AND dosen_id = ? ORDER BY id ASC");
mysqli_stmt_bind_param($stmt_tgs, 'ii', $id_kelas, $id_dosen);
mysqli_stmt_execute($stmt_tgs);
$res_tgs = mysqli_stmt_get_result($stmt_tgs);
while ($row = mysqli_fetch_assoc($res_tgs)) {
    $tugas[] = $row;
}
mysqli_stmt_close($stmt_tgs);

$ext_rows = [];
$stmt_ext_all = mysqli_prepare($conn, "SELECT p.*, m.npm, m.nama FROM lms_dosen.perpanjangan p JOIN lms_dosen.tugas t ON t.id = p.tugas_id JOIN lms_mahasiswa.mahasiswa m ON m.id = p.mhs_id WHERE t.kelas_id = ? AND t.dosen_id = ? ORDER BY p.id DESC");
mysqli_stmt_bind_param($stmt_ext_all, 'ii', $id_kelas, $id_dosen);
mysqli_stmt_execute($stmt_ext_all);
$res_ext_all = mysqli_stmt_get_result($stmt_ext_all);
while ($row = mysqli_fetch_assoc($res_ext_all)) {
    $ext_rows[] = $row;
}
mysqli_stmt_close($stmt_ext_all);

$ext_by_tugas = [];
foreach ($ext_rows as $xr) {
    $ext_by_tugas[(int) $xr['tugas_id']][] = $xr;
}

$n_m = count($materi);
$n_t = count($tugas);

$m_aktif = null;
if ($buka_m > 0) {
    for ($i = 0; $i < $n_m; $i++) {
        if ((int) $materi[$i]['id'] === $buka_m) {
            $m_aktif = $materi[$i];
            break;
        }
    }
}

$t_aktif = null;
if ($buka_t > 0) {
    for ($i = 0; $i < $n_t; $i++) {
        if ((int) $tugas[$i]['id'] === $buka_t) {
            $t_aktif = $tugas[$i];
            break;
        }
    }
}
?>

<div class="kls-wrap">
    <div class="kls-top">
        <div>
            <h1>Kelas</h1>
            <p class="kls-meta">
                <strong><?php echo e($kelas['nama']); ?></strong> (<?php echo e($kelas['kode']); ?> &mdash; <?php echo e($kelas['tahun_ajaran']); ?>)
            </p>
        </div>
        
        <?php if (!$m_aktif && !$t_aktif) { ?>
        <div class="kls-actions">
            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;">
                <?php echo csrf(); ?>
                <input type="hidden" name="a" value="addweek" />
                <button type="submit" class="kls-btn kls-btn-primary" style="border:none;">+ Tambah Week</button>
            </form>
            <?php if ($jml_week > 1) { ?>
                <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="delweek" />
                    <button class="kls-btn kls-btn-danger" type="submit">Hapus Week <?php echo $jml_week; ?></button>
                </form>
            <?php } ?>
        </div>
        <?php } ?>
    </div>

    <?php if ($m_aktif) {
        $mid    = (int) $m_aktif['id'];
        $f_cek  = glob(dirname(__DIR__) . '/uploads/materi/m_' . $mid . '.*');
        $f_nama = ($f_cek && isset($f_cek[0])) ? basename($f_cek[0]) : '';
    ?>
        <div class="kls-panel">
            <div class="kls-panel-head">
                <div>
                    <h2><?php echo e($m_aktif['judul']); ?></h2>
                    <p class="kls-meta">Materi &middot; Week <?php echo (int) $m_aktif['week']; ?></p>
                </div>
                <div class="kls-actions">
                    <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>">Kembali</a>
                    <a class="kls-btn kls-btn-primary" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>&amp;edit_m=<?php echo $mid; ?>">Edit</a>
                </div>
            </div>

            <div class="kls-panel-body">
                <?php if ($m_aktif['isi'] !== '') { ?>
                    <div style="margin-bottom: 20px; font-size: 14px; line-height: 1.6;">
                        <?php echo nl2br(e($m_aktif['isi'])); ?>
                    </div>
                <?php } ?>
                
                <p style="margin-top:20px; font-size:14px;">
                    <b>Lampiran :</b>
                    <?php if ($f_nama !== '') { ?>
                        <a href="<?php echo BASE . '/uploads/materi/' . e($f_nama); ?>" target="_blank" style="color:#1b365d; text-decoration:underline;"><?php echo e($f_nama); ?></a>
                    <?php } else { ?>
                        <span style="color:#666;">Tidak ada lampiran file.</span>
                    <?php } ?>
                </p>

                <div style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
                    <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>">
                        <?php echo csrf(); ?>
                        <input type="hidden" name="a" value="delmateri" />
                        <input type="hidden" name="i" value="<?php echo $mid; ?>" />
                        <button class="kls-btn kls-btn-danger" type="submit">Hapus Materi Ini</button>
                    </form>
                </div>
            </div>

            <?php if ($edit_m === $mid) { ?>
                <div class="kls-panel-body" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
                    <h3 style="margin-top:0;">Edit Materi</h3>
                    <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                        <?php echo csrf(); ?>
                        <input type="hidden" name="a" value="updmateri" />
                        <input type="hidden" name="i" value="<?php echo $mid; ?>" />

                        <div class="kls-field">
                            <label>Judul Materi</label>
                            <input type="text" name="judul" value="<?php echo e($m_aktif['judul']); ?>" required="required" />
                        </div>

                        <div class="kls-field">
                            <label>Isi / Catatan / Tautan</label>
                            <textarea name="isi" rows="3"><?php echo e($m_aktif['isi']); ?></textarea>
                        </div>

                        <div class="kls-field">
                            <label>Ganti Lampiran File (Opsional)</label>
                            <input type="file" name="berkas" />
                            <?php if ($f_nama !== '') { ?>
                                <small style="color:#666; display:block; margin-top:5px;">Lampiran sebelumnya: <?php echo e($f_nama); ?></small>
                            <?php } ?>
                        </div>

                        <div class="kls-form-actions">
                            <button type="submit" class="kls-btn kls-btn-primary">Simpan Perubahan</button>
                            <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>">Batal</a>
                        </div>
                    </form>
                </div>
            <?php } ?>
        </div>

    <?php } elseif ($t_aktif) {
        $tid        = (int) $t_aktif['id'];
        $daftar_ext = $ext_by_tugas[$tid] ?? [];
        $f_tgs      = $t_aktif['file_tugas'] ?? '';
    ?>
        <div class="kls-panel">
            <div class="kls-panel-head">
                <div>
                    <h2><?php echo e($t_aktif['judul']); ?></h2>
                    <p class="kls-meta">Tugas &middot; Week <?php echo (int) $t_aktif['week']; ?> &middot; Due: <?php echo e(date('d M Y, H:i', strtotime($t_aktif['deadline']))); ?></p>
                </div>
                <div class="kls-actions">
                    <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>">Kembali</a>
                    <a class="kls-btn" href="nilai.php?t=<?php echo $tid; ?>">Nilai</a>
                    <a class="kls-btn kls-btn-primary" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>&amp;edit_t=<?php echo $tid; ?>">Edit</a>
                </div>
            </div>

            <div class="kls-panel-body">
                <?php if ($t_aktif['deskripsi'] !== '') { ?>
                    <div style="margin-bottom: 20px; font-size: 14px; line-height: 1.6;">
                        <?php echo nl2br(e($t_aktif['deskripsi'])); ?>
                    </div>
                <?php } ?>

                <p style="margin-top:20px; font-size:14px;">
                    <b>Lampiran :</b>
                    <?php if ($f_tgs !== '' && is_file(dirname(__DIR__) . '/uploads/tugas/' . $f_tgs)) { ?>
                        <a href="<?php echo BASE . '/uploads/tugas/' . e($f_tgs); ?>" target="_blank" style="color:#1b365d; text-decoration:underline;"><?php echo e($f_tgs); ?></a>
                    <?php } else { ?>
                        <span style="color:#666;">Tidak ada lampiran file.</span>
                    <?php } ?>
                </p>

                <?php if (count($daftar_ext) > 0) { ?>
                    <div style="margin-top:20px; background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #e2e8f0;">
                        <b style="display:block; margin-bottom:10px;">Daftar Perpanjangan Waktu:</b>
                        <?php foreach ($daftar_ext as $x) { ?>
                            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="margin-bottom:8px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="delext" />
                                <input type="hidden" name="i" value="<?php echo (int) $x['id']; ?>" />
                                <span class="kls-ext-pill">
                                    <?php echo e($x['npm'] . ' ' . $x['nama'] . ' -> ' . $x['deadline_baru']); ?>
                                </span>
                                <?php if (!empty($x['alasan'])) { ?>
                                    <small style="color:#666;">(<?php echo e($x['alasan']); ?>)</small>
                                <?php } ?>
                                <button class="kls-btn kls-btn-danger" type="submit" style="padding:4px 8px; font-size:12px;">Cabut</button>
                            </form>
                        <?php } ?>
                    </div>
                <?php } ?>

                <div style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
                    <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>">
                        <?php echo csrf(); ?>
                        <input type="hidden" name="a" value="deltugas" />
                        <input type="hidden" name="i" value="<?php echo $tid; ?>" />
                        <button class="kls-btn kls-btn-danger" type="submit">Hapus Tugas Ini</button>
                    </form>
                </div>
            </div>

            <?php if ($edit_t === $tid) { ?>
                <div class="kls-panel-body" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
                    <h3 style="margin-top:0;">Edit Tugas</h3>
                    <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                        <?php echo csrf(); ?>
                        <input type="hidden" name="a" value="updtugas" />
                        <input type="hidden" name="i" value="<?php echo $tid; ?>" />

                        <div class="kls-grid-2">
                            <div class="kls-field">
                                <label>Judul Tugas</label>
                                <input type="text" name="judul" value="<?php echo e($t_aktif['judul']); ?>" required="required" />
                            </div>
                            <div class="kls-field">
                                <label>Deadline</label>
                                <input type="datetime-local" name="dl" value="<?php echo date('Y-m-d\TH:i', strtotime($t_aktif['deadline'])); ?>" required="required" />
                            </div>
                        </div>

                        <div class="kls-field">
                            <label>Deskripsi / Instruksi</label>
                            <textarea name="desc" rows="3"><?php echo e($t_aktif['deskripsi']); ?></textarea>
                        </div>

                        <div class="kls-field">
                            <label>Ganti Lampiran File (Opsional)</label>
                            <input type="file" name="berkas_tugas" />
                            <?php if ($f_tgs !== '') { ?>
                                <small style="color:#666; display:block; margin-top:5px;">File sebelumnya: <?php echo e($f_tgs); ?></small>
                            <?php } ?>
                        </div>

                        <div class="kls-form-actions">
                            <button type="submit" class="kls-btn kls-btn-primary">Simpan Perubahan</button>
                            <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>">Batal</a>
                        </div>
                    </form>
                </div>
            <?php } ?>
        </div>

    <?php } else {
        for ($w = 1; $w <= $jml_week; $w++) {
            $ada_isi = false;
    ?>
            <div class="kls-panel" id="week-<?php echo $w; ?>">
                <div class="kls-panel-head">
                    <h2>Week <?php echo $w; ?></h2>
                    <div class="kls-actions">
                        <a class="kls-btn kls-btn-primary" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;add_m=<?php echo $w; ?>">+ Materi</a>
                        <a class="kls-btn kls-btn-primary" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;add_t=<?php echo $w; ?>">+ Tugas</a>
                    </div>
                </div>

                <div class="kls-panel-body">
                    <?php if ($add_m === $w) { ?>
                        <div class="kls-form-box">
                            <h3>Tambah Materi</h3>
                            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="addmateri" />
                                <input type="hidden" name="week" value="<?php echo $w; ?>" />

                                <div class="kls-field">
                                    <label>Judul Materi</label>
                                    <input type="text" name="judul" placeholder="Contoh: Modul 2 - Normalisasi" required="required" />
                                </div>

                                <div class="kls-field">
                                    <label>Isi / Catatan</label>
                                    <textarea name="isi" rows="3" placeholder="Tulis ringkasan materi..."></textarea>
                                </div>

                                <div class="kls-field">
                                    <label>Lampiran File (Opsional)</label>
                                    <input type="file" name="berkas" />
                                </div>

                                <div class="kls-form-actions">
                                    <button type="submit" class="kls-btn kls-btn-primary">Simpan Materi</button>
                                    <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>">Batal</a>
                                </div>
                            </form>
                        </div>
                    <?php } ?>

                    <?php if ($add_t === $w) { ?>
                        <div class="kls-form-box">
                            <h3>Tambah Tugas</h3>
                            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="addtugas" />
                                <input type="hidden" name="week" value="<?php echo $w; ?>" />

                                <div class="kls-grid-2">
                                    <div class="kls-field">
                                        <label>Judul Tugas</label>
                                        <input type="text" name="judul" placeholder="Contoh: Tugas Praktikum" required="required" />
                                    </div>
                                    <div class="kls-field">
                                        <label>Deadline</label>
                                        <input type="datetime-local" name="dl" required="required" />
                                    </div>
                                </div>

                                <div class="kls-field">
                                    <label>Deskripsi / Instruksi</label>
                                    <textarea name="desc" rows="3" placeholder="Jelaskan instruksi..."></textarea>
                                </div>

                                <div class="kls-field">
                                    <label>Lampiran File Tugas (Opsional)</label>
                                    <input type="file" name="berkas_tugas" />
                                </div>

                                <div class="kls-form-actions">
                                    <button type="submit" class="kls-btn kls-btn-primary">Simpan Tugas</button>
                                    <a class="kls-btn" href="kelas.php?id=<?php echo $id_kelas; ?>">Batal</a>
                                </div>
                            </form>
                        </div>
                    <?php } ?>

                    <?php
                    for ($i = 0; $i < $n_m; $i++) {
                        $m = $materi[$i];
                        if ((int) $m['week'] === $w) {
                            $ada_isi = true;
                            $mid = (int) $m['id'];
                            $f_cek = glob(dirname(__DIR__) . '/uploads/materi/m_' . $mid . '.*');
                            $f_nama = ($f_cek && isset($f_cek[0])) ? basename($f_cek[0]) : '';
                    ?>
                            <div class="kls-item kls-item-materi">
                                <a href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>" class="kls-item-title">
                                    <?php echo e($m['judul']); ?>
                                </a>
                                <?php if ($f_nama !== '') { ?>
                                    <span class="kls-meta">(Lampiran: <?php echo e($f_nama); ?>)</span>
                                <?php } ?>

                                <?php if ($m['isi'] !== '') { ?>
                                    <p class="kls-item-desc"><?php echo nl2br(e($m['isi'])); ?></p>
                                <?php } ?>
                            </div>
                    <?php
                        }
                    }

                    for ($i = 0; $i < $n_t; $i++) {
                        $t = $tugas[$i];
                        if ((int) $t['week'] === $w) {
                            $ada_isi = true;
                            $tid = (int) $t['id'];
                    ?>
                            <div class="kls-item kls-item-tugas">
                                <a href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>" class="kls-item-title">
                                    <?php echo e($t['judul']); ?>
                                </a>
                                <div class="kls-meta">
                                    <b>Due:</b> <?php echo e(date('d M Y, H:i', strtotime($t['deadline']))); ?>
                                </div>
                                <?php if ($t['deskripsi'] !== '') { ?>
                                    <p class="kls-item-desc"><?php echo nl2br(e($t['deskripsi'])); ?></p>
                                <?php } ?>
                            </div>
                    <?php
                        }
                    }

                    if (!$ada_isi && $add_m !== $w && $add_t !== $w) {
                        echo '<p style="color:#666; font-style:italic;">Belum ada materi atau tugas di week ini.</p>';
                    }
                    ?>
                </div>
            </div>
    <?php
        }
    }
    ?>
</div>

<?php
bottom();
?>